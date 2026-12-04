<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\MaritalStatusHelper;
use common\models\Marriage;
use common\models\Resident;
use Yii;
use yii\db\Connection;
use yii\db\Exception;

class MarriageConcurrencyTest extends Unit
{
    public function testMarriageUpdateAndDivorceUnderIndependentLocks(): void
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
        foreach ([Marriage::class, Resident::class] as $class) {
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
                $groom = new Resident(['resident_name' => 'Marriage concurrency groom']);
                $bride = new Resident(['resident_name' => 'Marriage concurrency bride']);
                foreach ([$groom, $bride] as $resident) {
                    $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
                }
                $marriage = new Marriage([
                    'groom_id' => $groom->id, 'bride_id' => $bride->id,
                    'groom_name' => 'Recorded groom', 'bride_name' => 'Recorded bride',
                    'marriage_date' => '2020-03-01', 'notes' => 'Original notes',
                ]);
                $this->assertTrue($marriage->save(), json_encode($marriage->getErrors()));
                $setup->commit();
                $ids = [$groom->id, $bride->id];
                $marriageId = $marriage->id;
            } finally {
                if ($setup->getIsActive()) {
                    $setup->rollBack();
                }
            }
            $this->assertTrue($marriage->refresh());
            $snapshot = static fn (Connection $connection): array => [
                Marriage::find()->withDeleted()->byId($marriageId)->asArray()->one($connection),
                Resident::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all($connection),
            ];
            $before = $snapshot($db);
            $this->assertSame($before, $snapshot($other));
            $stale = Marriage::find()->byId($marriageId)->one($other);
            $this->assertNotNull($stale);
            $marriage->notes = 'Concurrent correction';
            $update = static fn (): bool => $marriage->save();
            $this->assertBlocked($other, Marriage::tableName(), (int) $marriageId, $marriage, $update);
            $this->assertSame($before, $snapshot($db));
            $this->assertSame($before, $snapshot($other));
            $this->assertTrue($update(), json_encode($marriage->getErrors()));
            $after = $snapshot($db);
            $this->assertSame($after, $snapshot($other));
            $this->assertSame((int) $before[0]['verlock'] + 1, (int) $after[0]['verlock']);
            $this->assertSame($before[1], $after[1]);

            Yii::$app->set('db', $other);
            try {
                $stale->notes = 'Stale correction';
                $state = $stale->getAttributes();
                $old = $stale->getOldAttributes();
                $this->assertFalse($stale->save(false));
                $this->assertSame($state, $stale->getAttributes());
                $this->assertSame($old, $stale->getOldAttributes());
                $stale->notes = $stale->getOldAttribute('notes');
                $this->assertFalse($stale->divorce('2021-01-01'));
                $this->assertTrue($stale->hasErrors('divorce_date'));
                $this->assertNull($other->getTransaction());
            } finally {
                Yii::$app->set('db', $db);
            }
            $this->assertSame($after, $snapshot($db));
            $competing = Marriage::find()->byId($marriageId)->one($other);
            $this->assertNotNull($competing);
            $divorce = static fn (): bool => $marriage->divorce('2021-01-01');
            foreach ([[Marriage::tableName(), $marriageId], [Resident::tableName(), $groom->id], [Resident::tableName(), $bride->id]] as [$table, $id]) {
                $this->assertBlocked($other, $table, (int) $id, $marriage, $divorce);
                $this->assertSame($after, $snapshot($db));
                $this->assertSame($after, $snapshot($other));
            }
            $this->assertTrue($divorce(), json_encode($marriage->getErrors()));
            $committed = $snapshot($db);
            $this->assertSame($committed, $snapshot($other));
            $this->assertSame((int) $after[0]['verlock'] + 1, (int) $committed[0]['verlock']);
            $this->assertSame('2021-01-01', $committed[0]['divorce_date']);
            foreach ($committed[1] as $index => $resident) {
                $this->assertSame(MaritalStatusHelper::DIVORCED, (int) $resident['marital_status']);
                $this->assertSame((int) $after[1][$index]['verlock'] + 1, (int) $resident['verlock']);
            }
            Yii::$app->set('db', $other);
            try {
                $state = $competing->getAttributes();
                $old = $competing->getOldAttributes();
                $this->assertFalse($competing->divorce('2021-02-01'));
                $this->assertSame($state, $competing->getAttributes());
                $this->assertSame($old, $competing->getOldAttributes());
                $this->assertNull($other->getTransaction());
            } finally {
                Yii::$app->set('db', $db);
            }
            $this->assertSame($committed, $snapshot($db));
        } finally {
            Yii::$app->set('db', $db);
            $other->close();
            $db->getTransaction()?->rollBack();
            try {
                if ($marriageId !== null) {
                    $cleanup = $db->beginTransaction();
                    try {
                        Marriage::deleteAll(['id' => $marriageId]);
                        Resident::deleteAll(['id' => $ids]);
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

    private function assertBlocked(Connection $locker, string $table, int $id, Marriage $record, callable $operation): void
    {
        $state = $record->getAttributes();
        $old = $record->getOldAttributes();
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
                $this->assertNull(Marriage::getDb()->getTransaction());
                $this->assertSame($state, $record->getAttributes());
                $this->assertSame($old, $record->getOldAttributes());
            }
        } finally {
            $lock->rollBack();
        }
    }
}
