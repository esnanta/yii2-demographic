<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\FamilyRelationshipHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;

class FamilyMemberTransferTest extends Unit
{
    public function testOrdinaryUpdatesCannotRewriteMembershipHistory(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'History test']);
            $other = new Resident(['resident_name' => 'Other resident']);
            $family = new Family();
            $destination = new Family();
            foreach ([$resident, $other, $family, $destination] as $record) {
                $this->assertTrue($record->save());
            }
            $member = new FamilyMember([
                'family_id' => $family->id,
                'resident_id' => $resident->id,
                'family_relationship' => FamilyRelationshipHelper::CHILD,
                'start_date' => '2020-01-01',
            ]);
            $this->assertTrue($member->save());
            foreach ([
                'family_id' => $destination->id,
                'resident_id' => $other->id,
                'family_relationship' => FamilyRelationshipHelper::OTHER,
                'start_date' => '2020-01-02',
                'end_date' => '2020-02-01',
            ] as $attribute => $value) {
                $original = $member->getOldAttribute($attribute);
                $member->$attribute = $value;
                $this->assertFalse($member->save());
                $this->assertFalse($member->save(false));
                $this->assertTrue($member->hasErrors($attribute));
                $this->assertSame((string) $original, (string) FamilyMember::findOne($member->id)->$attribute);
                $member->refresh();
            }
            $member->notes = 'Corrected notes';
            $this->assertTrue($member->save());
            $this->assertSame('Corrected notes', FamilyMember::findOne($member->id)->notes);
            $this->assertTrue($member->transferTo((int) $destination->id, date('Y-m-d')));
            $member->end_date = null;
            $this->assertFalse($member->save(false));
            $this->assertSame(date('Y-m-d'), FamilyMember::findOne($member->id)->end_date);
            $member->refresh();
            $member->notes = 'Historical annotation';
            $this->assertTrue($member->save());
            $this->assertSame('Historical annotation', FamilyMember::findOne($member->id)->notes);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testTransferPreservesHistoryAndRollsBackOnFailure(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $resident = new Resident(['resident_name' => 'Transfer test']);
            $this->assertTrue($resident->save());
            $source = new Family();
            $destination = new Family();
            $deleted = new Family();
            $this->assertTrue($source->save());
            $this->assertTrue($destination->save());
            $this->assertTrue($deleted->save());
            $this->assertTrue($deleted->softDelete());
            $member = new FamilyMember([
                'family_id' => $source->id,
                'resident_id' => $resident->id,
                'family_relationship' => FamilyRelationshipHelper::CHILD,
                'start_date' => '2020-01-01',
                'notes' => 'Original membership',
            ]);
            $this->assertTrue($member->save());
            $date = date('Y-m-d');

            $this->assertFalse($member->transferTo((int) $source->id, $date));
            $this->assertFalse($member->transferTo((int) $destination->id, '2020-01-01'));
            $this->assertFalse($member->transferTo((int) $destination->id, '2020-02-30'));
            $this->assertFalse($member->transferTo((int) $destination->id, $date, FamilyRelationshipHelper::HEAD));
            $before = $member->getAttributes();
            $oldState = $member->getOldAttributes();
            $persisted = FamilyMember::findOne($member->id)->getAttributes();
            $this->assertFalse($member->transferTo((int) $deleted->id, $date));
            $this->assertSame($before, $member->getAttributes());
            $this->assertSame($oldState, $member->getOldAttributes());
            $this->assertSame($persisted, FamilyMember::findOne($member->id)->getAttributes());
            $this->assertNull(FamilyMember::find()->byId($member->id)->one()->end_date);
            $this->assertSame(1, (int) FamilyMember::find()->byResident((int) $resident->id)->count());

            $stale = FamilyMember::findOne($member->id);
            $member->notes = 'Concurrent annotation';
            $this->assertTrue($member->save());
            $member->notes = 'Original membership';
            $this->assertTrue($member->save());
            $this->assertSame((int) $stale->verlock + 2, (int) $member->verlock);
            $snapshot = static fn (): array => FamilyMember::find()->withDeleted()
                ->byResident((int) $resident->id)->orderBy('id')->asArray()->all();
            $before = $snapshot();
            $state = $stale->captureAttributeState();
            $oldState = $stale->getOldAttributes();
            $this->assertFalse($stale->transferTo((int) $destination->id, $date));
            $this->assertTrue($stale->hasErrors('family_id'));
            $this->assertSame($state, $stale->captureAttributeState());
            $this->assertSame($oldState, $stale->getOldAttributes());
            $this->assertSame($before, $snapshot());

            $version = (int) $member->verlock;
            $this->assertTrue($member->transferTo((int) $destination->id, $date, FamilyRelationshipHelper::OTHER));
            $this->assertSame($version + 1, (int) $member->verlock);
            $this->assertSame($version + 1, (int) $member->getOldAttribute('verlock'));
            $this->assertSame($date, $member->end_date);
            $old = FamilyMember::find()->byId($member->id)->one();
            $this->assertSame((int) $source->id, (int) $old->family_id);
            $this->assertSame('2020-01-01', $old->start_date);
            $this->assertSame($date, $old->end_date);
            $this->assertSame('Original membership', $old->notes);
            $this->assertSame($version + 1, (int) $old->verlock);
            $current = FamilyMember::find()->byResident((int) $resident->id)->current($date)->all();
            $this->assertCount(1, $current);
            $this->assertSame((int) $destination->id, (int) $current[0]->family_id);
            $this->assertSame($date, $current[0]->start_date);
            $this->assertNull($current[0]->end_date);
            $this->assertSame(FamilyRelationshipHelper::OTHER, (int) $current[0]->family_relationship);
            $this->assertSame(0, (int) $current[0]->verlock);
            $after = $snapshot();
            $this->assertFalse($member->transferTo((int) $destination->id, $date));
            $this->assertSame(2, (int) FamilyMember::find()->byResident((int) $resident->id)->count());
            $this->assertSame($after, $snapshot());
        } finally {
            $transaction->rollBack();
        }
    }
}
