<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\FamilyRelationshipHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use Yii;
use yii\db\ActiveRecord;
use yii\db\Connection;
use yii\db\Exception;

class FamilyConcurrencyTest extends Unit
{
    public function testTransferAndHeadSuccessionUnderIndependentLocks(): void
    {
        $db = Family::getDb();
        // Committed fixtures must never be created in the development database.
        $testDsn = (string) env('TEST_DB_DSN');
        $developmentDsn = (string) env('DB_DSN');
        $this->assertSame($testDsn, $db->dsn);
        $this->assertSame('mysql', $db->driverName);
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $testDsn, $testMatch));
        $this->assertSame(1, preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $developmentDsn, $developmentMatch));
        $this->assertNotSame(strtolower($developmentMatch[1]), strtolower($testMatch[1]));
        $this->assertSame($testMatch[1], $db->createCommand('SELECT DATABASE()')->queryScalar());
        $this->assertNull($db->getTransaction(), 'Concurrency fixtures require a standalone transaction.');

        foreach ([Resident::class, Family::class, FamilyMember::class] as $model) {
            $engine = $db->createCommand(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table',
                [':table' => $db->schema->getRawTableName($model::tableName())]
            )->queryScalar();
            $this->assertSame('innodb', strtolower((string) $engine));
        }

        $other = new Connection([
            'dsn' => $db->dsn,
            'username' => $db->username,
            'password' => $db->password,
            'charset' => $db->charset,
            'tablePrefix' => $db->tablePrefix,
            'attributes' => $db->attributes,
        ]);
        $familyIds = [];
        $residentIds = [];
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
                $head = new Resident(['resident_name' => 'Concurrency former head']);
                $successor = new Resident(['resident_name' => 'Concurrency successor']);
                $moving = new Resident(['resident_name' => 'Concurrency moving resident']);
                foreach ([$head, $successor, $moving] as $resident) {
                    $this->saveRecord($resident);
                }
                $source = new Family(['head_id' => $head->id]);
                $destination = new Family();
                $alternate = new Family();
                foreach ([$source, $destination, $alternate] as $family) {
                    $this->saveRecord($family);
                }

                $start = date('Y-m-d', strtotime('-10 days'));
                $today = date('Y-m-d');
                $oldHead = FamilyMember::find()->byFamily((int) $source->id)->current()->one();
                $this->assertNotNull($oldHead);
                // Seed an earlier period so succession must preserve history.
                $this->assertSame(1, FamilyMember::updateAll(['start_date' => $start], ['id' => $oldHead->id]));
                $members = [];
                foreach ([$successor, $moving] as $resident) {
                    $member = new FamilyMember([
                        'family_id' => $source->id,
                        'resident_id' => $resident->id,
                        'family_relationship' => FamilyRelationshipHelper::CHILD,
                        'start_date' => $start,
                    ]);
                    $this->saveRecord($member);
                    $members[] = $member;
                }
                [$successorMember, $movingMember] = $members;
                $setup->commit();
                $familyIds = [$source->id, $destination->id, $alternate->id];
                $residentIds = [$head->id, $successor->id, $moving->id];
            } finally {
                if ($setup->getIsActive()) {
                    $setup->rollBack();
                }
            }

            $snapshot = static function (Connection $connection) use ($familyIds): array {
                return [
                    Family::find()->withDeleted()->andWhere(['id' => $familyIds])->orderBy('id')->asArray()->all($connection),
                    FamilyMember::find()->withDeleted()->andWhere(['family_id' => $familyIds])->orderBy('id')->asArray()->all($connection),
                ];
            };
            $before = $snapshot($db);
            $this->assertSame($before, $snapshot($other));
            $staleMember = FamilyMember::find()->byId($movingMember->id)->one($other);
            $staleFamily = Family::find()->byId($source->id)->one($other);
            $this->assertNotNull($staleMember);
            $this->assertNotNull($staleFamily);

            $transfer = static fn (): bool => $movingMember->transferTo((int) $destination->id, $today, FamilyRelationshipHelper::OTHER);
            // Block the initial source lock and then the destination lock reached after closing the source period.
            $this->assertLockTimeout($other, FamilyMember::tableName(), (int) $movingMember->id, $transfer);
            $this->assertSame($before, $snapshot($db));
            $this->assertSame($before, $snapshot($other));
            $this->assertLockTimeout($other, Family::tableName(), (int) $destination->id, $transfer);
            $this->assertSame($before, $snapshot($db));
            $this->assertSame($before, $snapshot($other));
            $this->assertNull($movingMember->end_date);
            $this->assertTrue($transfer(), json_encode($movingMember->getErrors()));

            $afterTransfer = $snapshot($db);
            $this->assertSame($afterTransfer, $snapshot($other));
            // Execute a competing request using the independently loaded stale instance and connection.
            Yii::$app->set('db', $other);
            try {
                $this->assertFalse($staleMember->transferTo((int) $alternate->id, $today));
                $this->assertTrue($staleMember->hasErrors('family_id'));
            } finally {
                Yii::$app->set('db', $db);
            }
            $this->assertSame($afterTransfer, $snapshot($db));
            $closed = FamilyMember::find()->byId($movingMember->id)->one();
            $this->assertSame($today, $closed->end_date);
            $this->assertSame($start, $closed->start_date);
            $current = FamilyMember::find()->byResident((int) $moving->id)->current()->all();
            $this->assertCount(1, $current);
            $this->assertSame((int) $destination->id, (int) $current[0]->family_id);
            $this->assertSame($today, $current[0]->start_date);
            $this->assertSame(2, (int) FamilyMember::find()->byResident((int) $moving->id)->count());

            $changeHead = static fn (): bool => $source->changeHead((int) $successor->id);
            // Block both the header lock and the membership reconciliation after the header write.
            $this->assertLockTimeout($other, Family::tableName(), (int) $source->id, $changeHead);
            $this->assertSame($afterTransfer, $snapshot($db));
            $this->assertSame($afterTransfer, $snapshot($other));
            $this->assertLockTimeout($other, FamilyMember::tableName(), (int) $successorMember->id, $changeHead);
            $this->assertSame($afterTransfer, $snapshot($db));
            $this->assertSame($afterTransfer, $snapshot($other));
            $this->assertSame((int) $head->id, (int) $source->head_id);
            $this->assertTrue($changeHead(), json_encode($source->getErrors()));

            $afterSuccession = $snapshot($db);
            $this->assertSame($afterSuccession, $snapshot($other));
            Yii::$app->set('db', $other);
            try {
                $this->assertFalse($staleFamily->changeHead(null));
                $this->assertTrue($staleFamily->hasErrors('head_id'));
            } finally {
                Yii::$app->set('db', $db);
            }
            $this->assertSame($afterSuccession, $snapshot($db));
            $this->assertTrue($source->refresh());
            $this->assertSame((int) $successor->id, (int) $source->head_id);
            $heads = FamilyMember::find()->byFamily((int) $source->id)->current()
                ->andWhere(['family_relationship' => FamilyRelationshipHelper::HEAD])->all();
            $this->assertCount(1, $heads);
            $this->assertSame((int) $successor->id, (int) $heads[0]->resident_id);
            $this->assertSame($today, FamilyMember::find()->byId($oldHead->id)->one()->end_date);
            $this->assertSame($today, FamilyMember::find()->byId($successorMember->id)->one()->end_date);
            $this->assertTrue(FamilyMember::find()->byFamily((int) $source->id)->byResident((int) $head->id)->current()->exists());
        } finally {
            Yii::$app->set('db', $db);
            $other->close();
            $db->getTransaction()?->rollBack();
            try {
                if ($familyIds !== []) {
                    // Physical removal is restricted to the committed synthetic fixture IDs.
                    $cleanup = $db->beginTransaction();
                    try {
                        FamilyMember::deleteAll(['family_id' => $familyIds]);
                        Family::deleteAll(['id' => $familyIds]);
                        Resident::deleteAll(['id' => $residentIds]);
                        $this->assertFalse(FamilyMember::find()->withDeleted()->andWhere(['family_id' => $familyIds])->exists());
                        $this->assertFalse(Family::find()->withDeleted()->andWhere(['id' => $familyIds])->exists());
                        $this->assertFalse(Resident::find()->withDeleted()->andWhere(['id' => $residentIds])->exists());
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

    private function saveRecord(ActiveRecord $record): void
    {
        $this->assertTrue($record->save(), json_encode($record->getErrors()));
    }

    private function assertLockTimeout(Connection $locker, string $table, int $id, callable $operation): void
    {
        $lock = $locker->beginTransaction();
        try {
            $this->assertSame($id, (int) $locker->createCommand(
                'SELECT [[id]] FROM ' . $table . ' WHERE [[id]] = :id FOR UPDATE',
                [':id' => $id]
            )->queryScalar());
            try {
                $operation();
                $this->fail('Expected an InnoDB lock wait timeout.');
            } catch (Exception $exception) {
                $this->assertSame(1205, (int) ($exception->errorInfo[1] ?? 0), $exception->getMessage());
                $this->assertNull(Family::getDb()->getTransaction(), 'Failed operation must roll back its transaction.');
            }
        } finally {
            $lock->rollBack();
        }
    }
}
