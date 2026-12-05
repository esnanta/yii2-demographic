<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\components\ResidentStatusSynchronizer;
use common\models\Deceased;
use common\models\Marriage;
use common\models\Resident;
use common\models\ResidentDisability;
use Yii;
use yii\db\Migration;
use yii\db\Query;

class DummyEventSeedTest extends Unit
{
    public function testEventsAndDerivedStatusesRoundTrip(): void
    {
        $db = Resident::getDb();
        $this->assertSame(env('TEST_DB_DSN'), $db->dsn);
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $db->dsn, $testMatch));
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', env('DB_DSN'), $developmentMatch));
        $this->assertNotSame(strtolower($developmentMatch[1]), strtolower($testMatch[1]));
        $this->assertSame($testMatch[1], $db->createCommand('SELECT DATABASE()')->queryScalar());
        require_once Yii::getAlias('@common/migrations/project/dummy/m261205_190000_seed_dummy_households.php');
        require_once Yii::getAlias('@common/migrations/project/dummy/m261205_190100_seed_dummy_events.php');
        $households = new \m261205_190000_seed_dummy_households(['db' => $db]);
        $events = new \m261205_190100_seed_dummy_events(['db' => $db]);
        $transaction = $db->beginTransaction();
        try {
            if (!(new Query())->from('{{%user}}')->where(['id' => 1])->exists($db)) {
                $fixture = require Yii::getAlias('@tests/common/fixtures/data/user.php');
                $db->createCommand()->insert('{{%user}}', $fixture[0])->execute();
            }
            $snapshot = static function () use ($db): array {
                $result = [];
                foreach (['resident', 'family', 'family_member', 'resident_disability', 'marriage', 'deceased', 'disability'] as $table) {
                    $result[$table] = (new Query())->from('{{%' . $table . '}}')->orderBy('id')->all($db);
                }
                return $result;
            };
            $before = $snapshot();
            $this->assertMigration($households, 'up');
            $baseline = $snapshot();
            $this->assertMigration($events, 'up');
            $seeded = $snapshot();
            $residents = Resident::find()->andWhere(['uuid' => array_column($households->dataset()['resident'], 'uuid')])->all();
            $ids = array_map('intval', array_column($residents, 'id'));
            $this->assertCount(200, $residents);
            $disabilities = ResidentDisability::find()->andWhere(['resident_id' => $ids])->all();
            $marriages = Marriage::find()->andWhere(['or', ['groom_id' => $ids], ['bride_id' => $ids]])->all();
            $deaths = Deceased::find()->andWhere(['resident_id' => $ids])->all();
            $this->assertCount(20, $disabilities);
            $this->assertCount(20, array_unique(array_column($disabilities, 'resident_id')));
            $this->assertCount(60, $marriages);
            $this->assertCount(20, $deaths);
            foreach (array_merge($disabilities, $marriages, $deaths) as $record) {
                $this->assertTrue($record->validate(), json_encode($record->getErrors()));
                $this->assertSame(0, (int) $record->verlock);
                $this->assertSame(1, (int) $record->created_by);
            }
            $deadIds = array_map('intval', array_column($deaths, 'resident_id'));
            $mix = ['ongoing' => 0, 'divorced' => 0, 'death' => 0, 'pending' => 0];
            foreach ($marriages as $record) {
                $key = $record->marriage_date === null ? 'pending' : ($record->divorce_date !== null ? 'divorced'
                    : (in_array((int) $record->groom_id, $deadIds, true) || in_array((int) $record->bride_id, $deadIds, true) ? 'death' : 'ongoing'));
                ++$mix[$key];
            }
            $this->assertSame(['ongoing' => 35, 'divorced' => 10, 'death' => 10, 'pending' => 5], $mix);
            $this->assertSame(20, count(array_filter($residents, static fn ($row) => (int) $row->life_status === 2)));
            $this->assertSame(10, count(array_filter($residents, static fn ($row) => (int) $row->marital_status === 4)));
            foreach ($residents as $resident) {
                $this->assertTrue(ResidentStatusSynchronizer::refresh((int) $resident->id));
                $this->assertTrue($resident->refresh());
                // Canonical synchronizer must have no correction to make.
                $this->assertSame($seeded['resident'][array_search((int) $resident->id, array_map('intval', array_column($seeded['resident'], 'id')), true)]['verlock'], $resident->verlock);
            }
            $this->assertSame($seeded, $snapshot());
            $this->assertSame($baseline['family'], $seeded['family']);
            $this->assertSame($baseline['family_member'], $seeded['family_member']);
            $this->assertSame($baseline['disability'], $seeded['disability']);
            $this->assertMigration($events, 'up', 'Unexpected dummy resident status');
            $this->assertSame($seeded, $snapshot());
            $death = $deaths[0];
            $db->createCommand()->update('{{%deceased}}', ['notes' => 'Changed'], ['id' => $death->id])->execute();
            $changed = $snapshot();
            $this->assertMigration($events, 'down', 'Modified dummy event');
            $this->assertSame($changed, $snapshot());
            $db->createCommand()->update('{{%deceased}}', ['notes' => $death->notes], ['id' => $death->id])->execute();
            $this->assertMigration($events, 'down');
            foreach ($residents as $resident) {
                $this->assertTrue($resident->refresh());
                $this->assertSame(1, (int) $resident->life_status);
                $this->assertNull($resident->marital_status);
            }
            $this->assertMigration($households, 'down');
            $this->assertSame($before, $snapshot());
        } finally {
            $transaction->rollBack();
        }
    }

    private function assertMigration(Migration $migration, string $direction, ?string $failure = null): void
    {
        ob_start();
        try {
            $result = $migration->$direction();
        } finally {
            $output = ob_get_clean();
        }
        if ($failure === null) {
            $this->assertNull($result, $output);
        } else {
            $this->assertFalse($result, $output);
            $this->assertStringContainsString($failure, $output);
        }
    }
}
