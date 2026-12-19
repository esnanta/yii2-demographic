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
                foreach (['resident', 'family', 'family_member', 'resident_disability', 'marriage', 'deceased', 'disability', 'religion', 'education', 'occupation', 'income', 'nationality', 'province', 'regency', 'district', 'village', 'system_db_migration', 'system_project_migration', 'system_rbac_migration', 'system_project_rbac_migration'] as $table) {
                    $result[$table] = (new Query())->from('{{%' . $table . '}}')->orderBy(str_ends_with($table, '_migration') ? 'version' : 'id')->all($db);
                }
                return $result;
            };
            // Include every ordinary migration history and the reference catalogue in the snapshot.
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
            foreach ($deaths as $death) {
                $this->assertSame($death->death_date, $death->issued_date);
            }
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
            $changedIssuedDate = (new \DateTimeImmutable($death->issued_date))->modify('+1 day')->format('Y-m-d');
            $db->createCommand()->update('{{%deceased}}', ['issued_date' => $changedIssuedDate], ['id' => $death->id])->execute();
            $changed = $snapshot();
            $this->assertMigration($events, 'down', 'Modified dummy event: ' . $death->uuid . '/issued_date');
            $this->assertSame($changed, $snapshot());
            $db->createCommand()->update('{{%deceased}}', ['issued_date' => $death->issued_date], ['id' => $death->id])->execute();
            $db->createCommand()->update('{{%deceased}}', ['notes' => 'Changed'], ['id' => $death->id])->execute();
            $changed = $snapshot();
            $this->assertMigration($events, 'down', 'Modified dummy event');
            $this->assertSame($changed, $snapshot());
            $db->createCommand()->update('{{%deceased}}', ['notes' => $death->notes], ['id' => $death->id])->execute();
            // A legal event created outside the seed must block event rollback.
            $external = 'f7d20261-2050-4d00-8000-990000000002';
            $db->createCommand()->insert('{{%marriage}}', [
                'groom_id' => $residents[0]->id,
                'groom_name' => $residents[0]->resident_name,
                'bride_name' => 'External rollback fixture',
                'created_at' => gmdate('Y-m-d H:i:s'),
                'uuid' => $external,
            ])->execute();
            $blocked = $snapshot();
            $this->assertMigration($events, 'down', 'External legal event references dummy residents');
            $this->assertSame($blocked, $snapshot());
            $db->createCommand()->delete('{{%marriage}}', ['uuid' => $external])->execute();
            $this->assertMigration($events, 'down');
            foreach ($residents as $resident) {
                $this->assertTrue($resident->refresh());
                $this->assertSame(1, (int) $resident->life_status);
                $this->assertNull($resident->marital_status);
            }
            // A non-owned family referencing a seeded resident must block household rollback.
            $externalFamily = 'f7d20261-2050-4d00-8000-990000000003';
            $db->createCommand()->insert('{{%family}}', [
                'head_id' => $residents[0]->id,
                'created_at' => gmdate('Y-m-d H:i:s'),
                'uuid' => $externalFamily,
            ])->execute();
            $blocked = $snapshot();
            $this->assertMigration($households, 'down', 'fk_family_head_id');
            $this->assertSame($blocked, $snapshot());
            $db->createCommand()->delete('{{%family}}', ['uuid' => $externalFamily])->execute();
            $this->assertMigration($households, 'down');
            $this->assertSame($before, $snapshot());

            // Reapply: compare business data by UUID, not regenerated surrogate IDs or audit times.
            $this->assertMigration($households, 'up');
            $this->assertMigration($events, 'up');
            $this->assertSame($this->businessDataset($seeded), $this->businessDataset($snapshot()));
            $this->assertMigration($events, 'down');
            $this->assertMigration($households, 'down');
            $this->assertSame($before, $snapshot());
        } finally {
            $transaction->rollBack();
        }
    }

    private function businessDataset(array $snapshot): array
    {
        $result = [];
        $relations = [
            'head_id' => 'resident', 'resident_id' => 'resident',
            'groom_id' => 'resident', 'bride_id' => 'resident', 'family_id' => 'family',
        ];
        $ids = [];
        foreach (['resident', 'family'] as $table) {
            $ids[$table] = array_column($snapshot[$table], 'uuid', 'id');
        }
        foreach (['resident', 'family', 'family_member', 'resident_disability', 'marriage', 'deceased'] as $table) {
            foreach ($snapshot[$table] as $row) {
                if (!str_starts_with($row['uuid'], 'f7d20261-2050-4d00-8000-')) {
                    continue;
                }
                unset($row['id'], $row['created_at'], $row['updated_at'], $row['deleted_at']);
                foreach ($relations as $column => $target) {
                    if (isset($row[$column])) {
                        $row[$column] = $ids[$target][$row[$column]];
                    }
                }
                $result[$table][$row['uuid']] = $row;
            }
            ksort($result[$table]);
        }
        return $result;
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
