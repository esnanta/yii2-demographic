<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Deceased;
use common\models\Education;
use common\models\Income;
use common\models\Nationality;
use common\models\Occupation;
use common\models\Religion;
use common\models\Resident;

class ResidentIntegrityTest extends Unit
{
    public function testIdentityNumberFormatAndUpdate(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $nik = '0' . str_pad((string) random_int(0, 999999999999999), 15, '0', STR_PAD_LEFT);
            $resident = new Resident(['resident_name' => 'Synthetic NIK test', 'identity_number' => $nik]);
            $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
            $resident->resident_name = 'Synthetic NIK updated';
            $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
            $this->assertSame($nik, Resident::findOne($resident->id)->identity_number);

            foreach ([substr($nik, 1), $nik . '0', 'a' . substr($nik, 1), $nik . "\n", ' ' . substr($nik, 1)] as $invalid) {
                $candidate = new Resident(['resident_name' => 'Invalid NIK', 'identity_number' => $invalid]);
                $this->assertFalse($candidate->validate(['identity_number']));
                $this->assertTrue($candidate->hasErrors('identity_number'));
            }
            $duplicate = new Resident(['resident_name' => 'Duplicate NIK', 'identity_number' => $nik]);
            $this->assertFalse($duplicate->validate(['identity_number']));
            $this->assertTrue($duplicate->hasErrors('identity_number'));
            $this->assertTrue($resident->softDelete());
            $this->assertFalse($duplicate->validate(['identity_number']));
            $this->assertTrue((new Resident(['resident_name' => 'Optional NIK']))->validate(['identity_number']));

            // The shared pattern must be usable by the client-side JavaScript RegExp.
            foreach ($resident->getActiveValidators('identity_number') as $validator) {
                if ($validator instanceof \yii\validators\RegularExpressionValidator) {
                    $this->assertSame('/^[0-9]{16}(?![\s\S])/', $validator->pattern);
                    return;
                }
            }
            $this->fail('Identity number format validator is missing.');
        } finally {
            $transaction->rollBack();
        }
    }

    public function testDeathHistoryProtectsResidentAndBirthDate(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'Integrity test', 'birth_date' => '1950-01-01']);
            $this->assertTrue($resident->save());
            $death = new Deceased(['resident_id' => $resident->id, 'death_date' => '2020-01-01']);
            $this->assertTrue($death->save());
            // Test the domain guards against the current resident version.
            $this->assertTrue($resident->refresh());
            $this->assertFalse($resident->softDelete());
            $this->assertTrue($resident->hasErrors('resident_name'));
            $resident->birth_date = '2021-01-01';
            $this->assertFalse($resident->save());
            $this->assertTrue($resident->hasErrors('birth_date'));
            $this->assertSame('1950-01-01', Resident::find()->byId($resident->id)->one()->birth_date);
            $resident->birth_date = '1949-01-01';
            $this->assertTrue($resident->save());
            $this->assertTrue($death->softDelete());
            $before = Resident::findOne($resident->id)->getAttributes();
            $this->assertFalse($resident->softDelete());
            $this->assertSame($before, Resident::findOne($resident->id)->getAttributes());
            $this->assertTrue($resident->refresh());
            $this->assertTrue($resident->softDelete());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testRestoreRequiresPersistedActiveMasterReferences(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            // Isolate income fixtures from existing seed ranges in this rollback-only transaction.
            foreach (Income::find()->all() as $row) {
                Income::updateAll(['is_deleted' => 1], ['id' => $row->id]);
            }
            $masters = [
                'religion_id' => new Religion(['title' => 'Resident restore religion']),
                'education_id' => new Education(['title' => 'Resident restore education']),
                'occupation_id' => new Occupation(['title' => 'Resident restore occupation']),
                'nationality_id' => new Nationality(['title' => 'Resident restore nationality']),
                'income_id' => new Income(['title' => 'Resident restore income', 'min_amount' => 10, 'max_amount' => 20]),
            ];
            $attributes = ['resident_name' => 'Resident restore original', 'birth_date' => '1950-01-01'];
            foreach ($masters as $field => $master) {
                $this->assertTrue($master->save(), json_encode($master->getErrors()));
                $attributes[$field] = $master->id;
            }
            $resident = new Resident($attributes);
            $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
            $this->assertTrue($resident->refresh());
            $this->assertTrue($resident->softDelete());

            $records = array_merge([$resident], array_values($masters));
            $snapshot = static function () use ($records): array {
                return array_map(static fn ($record) =>
                    $record::find()->withDeleted()->byId($record->id)->asArray()->one(), $records);
            };
            foreach ($masters as $field => $master) {
                $this->assertTrue($master->softDelete());
                $before = $snapshot();
                $resident->$field = null;
                $resident->resident_name = 'Unsaved resident correction';
                $state = $resident->captureAttributeState();
                $old = $resident->getOldAttributes();
                $this->assertFalse($resident->restore());
                $this->assertTrue($resident->hasErrors($field));
                $this->assertSame($before, $snapshot());
                $this->assertSame($state, $resident->captureAttributeState());
                $this->assertSame($old, $resident->getOldAttributes());
                $this->assertTrue($master->restore(), json_encode($master->getErrors()));
            }

            $stale = Resident::find()->deleted()->byId($resident->id)->one();
            $this->assertNotNull($stale);
            $previous = $stale->getAttributes();
            $this->assertTrue($resident->restore(), json_encode($resident->getErrors()));
            $this->assertFalse($resident->hasErrors());
            foreach ($attributes as $field => $value) {
                $this->assertSame((string) $value, (string) $resident->$field);
            }
            foreach (['id', 'uuid', 'created_at', 'created_by', 'life_status', 'marital_status'] as $field) {
                $this->assertSame($previous[$field], $resident->$field);
            }
            $this->assertSame((int) $previous['verlock'] + 1, (int) $resident->verlock);
            $this->assertSame(0, (int) $resident->is_deleted);
            $this->assertNull($resident->deleted_at);
            $this->assertNull($resident->deleted_by);
            $this->assertSame([], $resident->getDirtyAttributes());
            $this->assertSame($resident->getAttributes(), Resident::findOne($resident->id)->getAttributes());

            $this->assertTrue($resident->softDelete());
            $before = $snapshot();
            $this->assertFalse($stale->restore());
            $this->assertSame($before, $snapshot());
            $this->assertTrue($resident->restore());

            $optional = new Resident(['resident_name' => 'Resident without master references']);
            $this->assertTrue($optional->save());
            $this->assertTrue($optional->softDelete());
            $this->assertTrue($optional->restore(), json_encode($optional->getErrors()));
            foreach (array_keys($masters) as $field) {
                $this->assertNull($optional->$field);
            }
        } finally {
            $transaction->rollBack();
        }
    }
}
