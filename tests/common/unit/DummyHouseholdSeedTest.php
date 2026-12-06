<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\FamilyRelationshipHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use Yii;
use yii\db\Query;

class DummyHouseholdSeedTest extends Unit
{
    public function testDeterministicHouseholdsAndRollback(): void
    {
        $db = Resident::getDb();
        $this->assertSame(env('TEST_DB_DSN'), $db->dsn);
        $this->assertNotSame(env('DB_DSN'), $db->dsn);
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $db->dsn, $testMatch));
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', env('DB_DSN'), $developmentMatch));
        $this->assertNotSame(strtolower($developmentMatch[1]), strtolower($testMatch[1]));
        $this->assertSame($testMatch[1], $db->createCommand('SELECT DATABASE()')->queryScalar());
        require_once Yii::getAlias('@common/migrations/project/dummy/m261205_190000_seed_dummy_households.php');
        $migration = new \m261205_190000_seed_dummy_households(['db' => $db]);
        $transaction = $db->beginTransaction();
        try {
            // Reuse the existing webmaster fixture without loading/truncating the user table.
            // The outer transaction removes this row if it was absent before the test.
            if (!(new Query())->from('{{%user}}')->where(['id' => 1])->exists($db)) {
                $fixture = require Yii::getAlias('@tests/common/fixtures/data/user.php');
                $db->createCommand()->insert('{{%user}}', $fixture[0])->execute();
            }
            $this->assertTrue((new Query())->from('{{%user}}')->where(['id' => 1])->exists($db));
            $data = $migration->dataset();
            $this->assertSame($data, $migration->dataset());
            $this->assertCount(200, $data['resident']);
            $this->assertCount(50, $data['family']);
            $this->assertCount(200, $data['family_member']);
            $snapshot = static function () use ($db): array {
                $result = [];
                foreach (['resident', 'family', 'family_member', 'religion', 'education', 'occupation', 'income', 'nationality', 'province', 'regency', 'district', 'village'] as $table) {
                    $result[$table] = (new Query())->from('{{%' . $table . '}}')->orderBy('id')->all($db);
                }
                return $result;
            };
            $before = $snapshot();
            // A late family collision must also roll back previously inserted residents.
            $lastFamily = end($data['family']);
            $db->createCommand()->insert('{{%family}}', [
                'family_register_number' => $lastFamily['family_register_number'],
                'created_at' => gmdate('Y-m-d H:i:s'),
                'uuid' => 'f7d20261-2050-4d00-8000-990000000001',
            ])->execute();
            $collision = $snapshot();
            $this->assertMigrationFails($migration, 'up', 'ux_family_family_register_number');
            $this->assertSame($collision, $snapshot());
            $db->createCommand()->delete('{{%family}}', ['uuid' => 'f7d20261-2050-4d00-8000-990000000001'])->execute();
            $this->assertMigrationSucceeds($migration, 'up');
            $residentIds = array_column($data['resident'], 'uuid');
            $residents = Resident::find()->andWhere(['uuid' => $residentIds])->all();
            $this->assertCount(200, $residents);
            $wna = (new Query())->from('{{%nationality}}')->select('id')->where(['title' => 'Warga Negara Asing (WNA)'])->scalar($db);
            $foreign = 0;
            foreach ($residents as $resident) {
                $this->assertTrue($resident->validate(), json_encode($resident->getErrors()));
                $this->assertSame(0, (int) $resident->verlock);
                $this->assertSame(1, (int) $resident->created_by);
                $this->assertSame(1, (int) $resident->life_status);
                $this->assertNull($resident->marital_status);
                $this->assertCount(1, $resident->currentFamilyMembers);
                $foreign += (int) ((int) $resident->nationality_id === (int) $wna);
            }
            $this->assertSame(10, $foreign);
            $families = Family::find()->andWhere(['uuid' => array_column($data['family'], 'uuid')])->all();
            $this->assertCount(50, $families);
            foreach ($families as $family) {
                $this->assertTrue($family->validate(), json_encode($family->getErrors()));
                $heads = $family->getCurrentFamilyMembers()->andWhere(['family_relationship' => FamilyRelationshipHelper::HEAD])->all();
                $this->assertCount(1, $heads);
                $this->assertSame((int) $family->head_id, (int) $heads[0]->resident_id);
            }
            $members = FamilyMember::find()->andWhere(['uuid' => array_column($data['family_member'], 'uuid')])->all();
            $this->assertCount(200, $members);
            foreach ($members as $member) {
                $this->assertTrue($member->validate(), json_encode($member->getErrors()));
                $this->assertNull($member->end_date);
            }
            // A collision must not append partial duplicate data.
            $seeded = $snapshot();
            $this->assertMigrationFails($migration, 'up', 'Duplicate entry');
            $this->assertSame($seeded, $snapshot());
            // Refuse rollback of a changed row before deleting any owned data.
            $resident = $residents[0];
            $db->createCommand()->update('{{%resident}}', ['notes' => 'Changed dummy data'], ['id' => $resident->id])->execute();
            $changed = $snapshot();
            $this->assertMigrationFails($migration, 'down', 'Modified dummy row');
            $this->assertSame($changed, $snapshot());
            $db->createCommand()->update('{{%resident}}', ['notes' => $resident->notes], ['id' => $resident->id])->execute();
            $this->assertMigrationSucceeds($migration, 'down');
            $this->assertSame($before, $snapshot());
        } finally {
            $transaction->rollBack();
        }
    }
    private function assertMigrationFails(\yii\db\Migration $migration, string $direction, string $reason): void
    {
        ob_start();
        try {
            $result = $migration->$direction();
        } finally {
            $output = ob_get_clean();
        }
        $this->assertFalse($result, $output);
        $this->assertStringContainsString($reason, $output);
    }

    /** Yii catches migration exceptions and prints them instead of propagating them. */
    private function assertMigrationSucceeds(\yii\db\Migration $migration, string $direction): void
    {
        ob_start();
        try {
            $result = $migration->$direction();
        } finally {
            $output = ob_get_clean();
        }
        $this->assertNull($result, 'Migration ' . $direction . ' failed: ' . $output);
    }
}
