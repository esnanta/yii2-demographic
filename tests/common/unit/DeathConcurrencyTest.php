<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\MaritalStatusHelper;
use common\helpers\LifeStatusHelper;
use common\models\Deceased;
use common\models\Marriage;
use common\models\Resident;
use Yii;
use yii\db\Connection;
use yii\db\Exception;

class DeathConcurrencyTest extends Unit
{
    public function testDeathLifecycleUnderIndependentLocks(): void
    {
        $db = Marriage::getDb();
        $testDsn = (string) env('TEST_DB_DSN');
        $developmentDsn = (string) env('DB_DSN');
        $this->assertSame($testDsn, $db->dsn);
        $this->assertSame('mysql', $db->driverName);
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $testDsn, $testMatch));
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $developmentDsn, $developmentMatch));
        $this->assertNotSame(strtolower($developmentMatch[1]), strtolower($testMatch[1]));
        $this->assertSame($testMatch[1], $db->createCommand('SELECT DATABASE()')->queryScalar());
        $this->assertNull($db->getTransaction());
        foreach ([Deceased::class, Marriage::class, Resident::class] as $class) {
            $engine = $db->createCommand(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
                [':table' => $db->schema->getRawTableName($class::tableName())]
            )->queryScalar();
            $this->assertSame('innodb', strtolower((string) $engine));
        }

        $other = new Connection([
            'dsn' => $db->dsn, 'username' => $db->username, 'password' => $db->password,
            'charset' => $db->charset, 'tablePrefix' => $db->tablePrefix, 'attributes' => $db->attributes,
        ]);
        $ids = [];
        $marriageId = null;
        $timeout = (int) $db->createCommand('SELECT @@SESSION.innodb_lock_wait_timeout')->queryScalar();
        try {
            $other->open();
            $this->assertSame($testMatch[1], $other->createCommand('SELECT DATABASE()')->queryScalar());
            $this->assertNotSame(
                (string) $db->createCommand('SELECT CONNECTION_ID()')->queryScalar(),
                (string) $other->createCommand('SELECT CONNECTION_ID()')->queryScalar()
            );
            $db->createCommand('SET SESSION innodb_lock_wait_timeout = 1')->execute();
            $other->createCommand('SET SESSION innodb_lock_wait_timeout = 1')->execute();
            $setup = $db->beginTransaction();
            try {
                $survivor = new Resident(['resident_name' => 'Death concurrency survivor']);
                $person = new Resident(['resident_name' => 'Death concurrency person']);
                foreach ([$survivor, $person] as $resident) {
                    $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
                }
                $marriage = new Marriage([
                    'groom_id' => $survivor->id, 'bride_id' => $person->id,
                    'groom_name' => $survivor->resident_name, 'bride_name' => $person->resident_name,
                    'marriage_date' => '2020-01-01',
                ]);
                $this->assertTrue($marriage->save(), json_encode($marriage->getErrors()));
                $setup->commit();
                $ids = [$survivor->id, $person->id];
                $marriageId = $marriage->id;
            } finally {
                if ($setup->getIsActive()) {
                    $setup->rollBack();
                }
            }
            $snapshot = static fn (Connection $connection): array => [
                Deceased::find()->withDeleted()->byResident((int) $person->id)->asArray()->all($connection),
                Resident::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all($connection),
                Marriage::find()->withDeleted()->byId($marriageId)->asArray()->one($connection),
            ];
            $assertBoth = function (array $expected) use ($db, $other, $snapshot): void {
                $this->assertSame($expected, $snapshot($db));
                $this->assertSame($expected, $snapshot($other));
            };
            $death = new Deceased(['resident_id' => $person->id, 'death_date' => '2022-01-01']);
            $before = $snapshot($db);
            foreach ([[Resident::tableName(), $person->id], [Resident::tableName(), $survivor->id],
                [Marriage::tableName(), $marriageId]] as [$table, $id]) {
                $this->assertBlocked($other, $table, (int) $id, $death, fn () => $death->save());
                $assertBoth($before);
            }
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertTrue($death->refresh());
            $created = $snapshot($db);
            $assertBoth($created);
            $this->assertCount(1, $created[0]);
            $this->assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($person->id)->life_status);
            $this->assertSame(MaritalStatusHelper::WIDOWED, (int) Resident::findOne($survivor->id)->marital_status);
            $this->assertSame($before[2], $created[2]);

            $stale = Deceased::find()->byId($death->id)->one($other);
            $this->assertNotNull($stale);
            $death->notes = 'Concurrent correction';
            $this->assertBlocked($other, Deceased::tableName(), (int) $death->id, $death, fn () => $death->save());
            $assertBoth($created);
            $this->assertTrue($death->save());
            $corrected = $snapshot($db);
            $assertBoth($corrected);
            $this->assertSame((int) $created[0][0]['verlock'] + 1, (int) $corrected[0][0]['verlock']);
            $this->assertSame($created[1], $corrected[1]);

            Yii::$app->set('db', $other);
            try {
                $stale->notes = 'Stale correction';
                $state = $stale->captureAttributeState();
                $old = $stale->getOldAttributes();
                try {
                    $stale->save(false);
                    $this->fail('Expected stale death correction to fail.');
                } catch (\yii\db\StaleObjectException $exception) {
                    $this->assertSame($state, $stale->captureAttributeState());
                    $this->assertSame($old, $stale->getOldAttributes());
                }
                $duplicate = new Deceased(['resident_id' => $person->id, 'death_date' => '2022-01-01']);
                $this->assertFalse($duplicate->save());
                $this->assertTrue($duplicate->hasErrors('resident_id'));
                $this->assertTrue($duplicate->getIsNewRecord());
                $this->assertNull($other->getTransaction());
            } finally {
                Yii::$app->set('db', $db);
            }
            $assertBoth($corrected);

            $this->assertBlocked($other, Deceased::tableName(), (int) $death->id, $death, fn () => $death->softDelete());
            $assertBoth($corrected);
            $this->assertTrue($death->softDelete());
            $deleted = $snapshot($db);
            $assertBoth($deleted);
            $this->assertSame(1, (int) $deleted[0][0]['is_deleted']);
            $this->assertSame((int) $corrected[0][0]['verlock'] + 1, (int) $deleted[0][0]['verlock']);
            $this->assertSame(LifeStatusHelper::ALIVE, (int) Resident::findOne($person->id)->life_status);
            $this->assertSame(MaritalStatusHelper::MARRIED, (int) Resident::findOne($survivor->id)->marital_status);

            $this->assertBlocked($other, Deceased::tableName(), (int) $death->id, $death, fn () => $death->restore());
            $assertBoth($deleted);
            $this->assertTrue($death->restore(), json_encode($death->getErrors()));
            $restored = $snapshot($db);
            $assertBoth($restored);
            $this->assertSame(0, (int) $restored[0][0]['is_deleted']);
            $this->assertSame((int) $deleted[0][0]['verlock'] + 1, (int) $restored[0][0]['verlock']);
            $this->assertSame($created[0][0]['uuid'], $restored[0][0]['uuid']);
            $this->assertSame('Concurrent correction', $restored[0][0]['notes']);
            $this->assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($person->id)->life_status);
            $this->assertSame(MaritalStatusHelper::WIDOWED, (int) Resident::findOne($survivor->id)->marital_status);
            $this->assertSame($before[2], $restored[2]);
        } finally {
            Yii::$app->set('db', $db);
            $other->close();
            $db->getTransaction()?->rollBack();
            try {
                if ($ids !== []) {
                    $cleanup = $db->beginTransaction();
                    try {
                        Deceased::deleteAll(['resident_id' => $ids]);
                        Marriage::deleteAll(['id' => $marriageId]);
                        Resident::deleteAll(['id' => $ids]);
                        $this->assertFalse(Deceased::find()->withDeleted()->andWhere(['resident_id' => $ids])->exists());
                        $this->assertFalse(Marriage::find()->withDeleted()->byId($marriageId)->exists());
                        $this->assertFalse(Resident::find()->withDeleted()->andWhere(['id' => $ids])->exists());
                        $cleanup->commit();
                    } finally {
                        if ($cleanup->getIsActive()) {
                            $cleanup->rollBack();
                        }
                    }
                }
            } finally {
                $db->createCommand('SET SESSION innodb_lock_wait_timeout = ' . $timeout)->execute();
            }
        }
    }

    private function assertBlocked(Connection $locker, string $table, int $id, Deceased $record, callable $operation): void
    {
        $state = $record->captureAttributeState();
        $old = $record->getOldAttributes();
        $new = $record->getIsNewRecord();
        $lock = $locker->beginTransaction();
        try {
            $this->assertSame($id, (int) $locker->createCommand(
                'SELECT [[id]] FROM ' . $table . ' WHERE [[id]] = :id FOR UPDATE', [':id' => $id]
            )->queryScalar());
            try {
                $operation();
                $this->fail('Expected an InnoDB lock wait timeout.');
            } catch (Exception $exception) {
                $this->assertSame(1205, (int) ($exception->errorInfo[1] ?? 0), $exception->getMessage());
                $this->assertNull(Deceased::getDb()->getTransaction());
                $this->assertSame($state, $record->captureAttributeState());
                $this->assertSame($old, $record->getOldAttributes());
                $this->assertSame($new, $record->getIsNewRecord());
            }
        } finally {
            $lock->rollBack();
        }
    }
}
