<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\base\BaseActiveRecord;
use common\models\Province;
use common\models\Regency;
use common\models\Family;
use common\models\Religion;
use common\models\Resident;
use common\models\Disability;
use common\models\ResidentDisability;
use common\models\Income;
use Yii;
use yii\db\Connection;
use yii\db\Exception;

class ReferenceConcurrencyTest extends Unit
{
    public function testReferenceRemovalAndDependentWrites(): void
    {
        $db = Resident::getDb();
        $other = $this->openIndependentConnection($db, [
            Province::class, Regency::class, Family::class, Religion::class,
            Resident::class, Disability::class, ResidentDisability::class,
        ]);
        $timeout = (int) $db->createCommand('SELECT @@SESSION.innodb_lock_wait_timeout')->queryScalar();
        $fixtures = [];
        try {
            $db->createCommand('SET SESSION innodb_lock_wait_timeout = 1')->execute();
            $province = new Province(['title' => 'Concurrent reference province']);
            $religion = new Religion(['title' => 'Concurrent reference religion']);
            $disability = new Disability(['title' => 'Concurrent reference disability']);
            $resident = new Resident(['resident_name' => 'Concurrent disability resident']);
            foreach ([$province, $religion, $disability, $resident] as $record) {
                $this->assertTrue($record->save(), json_encode($record->getErrors()));
                $fixtures[] = $record;
            }
            $cases = [
                [$province, new Regency(['title' => 'Concurrent regency', 'province_id' => $province->id])],
                [$province, new Family(['province_id' => $province->id])],
                [$religion, new Resident(['resident_name' => 'Concurrent religion resident', 'religion_id' => $religion->id])],
                [$resident, new ResidentDisability(['resident_id' => $resident->id, 'disability_id' => $disability->id])],
            ];
            foreach ($cases as [$parent, $child]) {
                $before = $this->snapshot($fixtures, $db);
                $lock = $other->beginTransaction();
                try {
                    $this->lockRow($other, $parent);
                    $this->assertBlocked($child, fn () => $child->save(false));
                    $this->assertSame($before, $this->snapshot($fixtures, $db));
                } finally {
                    $lock->rollBack();
                }

                // A committed dependent must be visible to a deletion started in an older snapshot.
                $outer = $db->beginTransaction(\yii\db\Transaction::REPEATABLE_READ);
                $childCommitted = false;
                try {
                    $this->assertSame($before, $this->snapshot($fixtures, $db));
                    Yii::$app->set('db', $other);
                    try {
                        $this->assertTrue($child->save(), json_encode($child->getErrors()));
                        $fixtures[] = $child;
                        $childCommitted = true;
                    } finally {
                        Yii::$app->set('db', $db);
                    }
                    $this->assertFalse($parent->softDelete());
                    $this->assertTrue($parent->hasErrors());
                } finally {
                    $outer->rollBack();
                }
                $this->assertTrue($childCommitted);
                $this->assertSame($this->snapshot($fixtures, $db), $this->snapshot($fixtures, $other));
                $this->assertTrue($child->softDelete());
                $this->assertTrue($parent->softDelete());

                // Restoration must preserve the original reference even when it is inactive.
                $before = $this->snapshot($fixtures, $db);
                $state = $child->captureAttributeState();
                $this->assertFalse($child->restore());
                $this->assertSame($state, $child->captureAttributeState());
                $this->assertSame($before, $this->snapshot($fixtures, $db));
                $this->assertSame($before, $this->snapshot($fixtures, $other));
                $this->assertTrue($parent->restore(), json_encode($parent->getErrors()));
                $lock = $other->beginTransaction();
                try {
                    $this->lockRow($other, $parent);
                    $this->assertBlocked($child, fn () => $child->restore());
                } finally {
                    $lock->rollBack();
                }
                $this->assertTrue($child->restore(), json_encode($child->getErrors()));
                $this->assertFalse($parent->softDelete());
                $this->assertTrue($child->softDelete());
            }
        } finally {
            Yii::$app->set('db', $db);
            $other->close();
            $db->getTransaction()?->rollBack();
            try {
                foreach (array_reverse($fixtures) as $record) {
                    $record::deleteAll(['id' => $record->id]);
                }
            } finally {
                $db->createCommand('SET SESSION innodb_lock_wait_timeout = ' . $timeout)->execute();
            }
        }
    }

    public function testIncomeRangeChecksLockedAndCommittedRows(): void
    {
        $db = Income::getDb();
        $other = $this->openIndependentConnection($db, [Income::class]);
        $timeout = (int) $db->createCommand('SELECT @@SESSION.innodb_lock_wait_timeout')->queryScalar();
        $fixtures = [];
        try {
            $db->createCommand('SET SESSION innodb_lock_wait_timeout = 1')->execute();
            // Use an existing active range as the conflicting row, without changing it.
            $existing = Income::find()->orderBy('id')->one();
            if ($existing === null) {
                $existing = new Income(['title' => 'Concurrent income anchor', 'min_amount' => 100, 'max_amount' => 200]);
                $this->assertTrue($existing->save());
                $fixtures[] = $existing;
            }
            $before = $existing->getAttributes();
            $candidate = new Income([
                'title' => 'Concurrent overlapping income',
                'min_amount' => $existing->min_amount,
                'max_amount' => $existing->max_amount,
            ]);
            $count = Income::find()->withDeleted()->count();
            $lock = $other->beginTransaction();
            try {
                $this->lockRow($other, $existing);
                $this->assertBlocked($candidate, fn () => $candidate->save(false));
            } finally {
                $lock->rollBack();
            }
            $this->assertFalse($candidate->save(false));
            $this->assertTrue($candidate->hasErrors('min_amount'));
            $this->assertTrue($candidate->getIsNewRecord());
            $this->assertSame($count, Income::find()->withDeleted()->count());
            $this->assertSame($before, Income::find()->byId($existing->id)->one($other)->getAttributes());
            $this->assertNull($db->getTransaction());
        } finally {
            $other->close();
            $db->getTransaction()?->rollBack();
            try {
                foreach ($fixtures as $record) {
                    Income::deleteAll(['id' => $record->id]);
                }
            } finally {
                $db->createCommand('SET SESSION innodb_lock_wait_timeout = ' . $timeout)->execute();
            }
        }
    }

    private function openIndependentConnection(Connection $db, array $classes): Connection
    {
        $testDsn = (string) env('TEST_DB_DSN');
        $developmentDsn = (string) env('DB_DSN');
        $this->assertSame($testDsn, $db->dsn);
        $this->assertSame('mysql', $db->driverName);
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $testDsn, $testMatch));
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $developmentDsn, $developmentMatch));
        $this->assertNotSame(strtolower($developmentMatch[1]), strtolower($testMatch[1]));
        $this->assertSame($testMatch[1], $db->createCommand('SELECT DATABASE()')->queryScalar());
        $this->assertNull($db->getTransaction());
        foreach ($classes as $class) {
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
        $other->open();
        $this->assertSame($testMatch[1], $other->createCommand('SELECT DATABASE()')->queryScalar());
        $this->assertNotSame(
            (string) $db->createCommand('SELECT CONNECTION_ID()')->queryScalar(),
            (string) $other->createCommand('SELECT CONNECTION_ID()')->queryScalar()
        );
        $other->createCommand('SET SESSION innodb_lock_wait_timeout = 1')->execute();
        return $other;
    }

    private function snapshot(array $records, Connection $db): array
    {
        return array_map(static fn ($record) =>
            $record::find()->withDeleted()->byId($record->id)->asArray()->one($db), $records);
    }

    private function lockRow(Connection $db, BaseActiveRecord $record): void
    {
        $this->assertSame((int) $record->id, (int) $db->createCommand(
            'SELECT [[id]] FROM ' . $record::tableName() . ' WHERE [[id]] = :id FOR UPDATE',
            [':id' => $record->id]
        )->queryScalar());
    }

    private function assertBlocked(BaseActiveRecord $record, callable $operation): void
    {
        $state = $record->captureAttributeState();
        $old = $record->getOldAttributes();
        $new = $record->getIsNewRecord();
        try {
            $operation();
            $this->fail('Expected an InnoDB lock wait timeout.');
        } catch (Exception $exception) {
            $this->assertSame(1205, (int) ($exception->errorInfo[1] ?? 0), $exception->getMessage());
            $this->assertNull($record::getDb()->getTransaction());
            $this->assertSame($state, $record->captureAttributeState());
            $this->assertSame($old, $record->getOldAttributes());
            $this->assertSame($new, $record->getIsNewRecord());
        }
    }
}
