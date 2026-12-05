<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\FamilyRelationshipHelper;
use common\helpers\LifeStatusHelper;
use common\models\Deceased;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;

class FamilyHeadSuccessionTest extends Unit
{
    public function testDeathLifecyclePreservesFamilyHistory(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $head = new Resident(['resident_name' => 'Death history head']);
            $successor = new Resident(['resident_name' => 'Death history successor']);
            $ordinary = new Resident(['resident_name' => 'Death history member']);
            foreach ([$head, $successor, $ordinary] as $resident) {
                $this->assertTrue($resident->save());
            }
            $family = new Family(['head_id' => $head->id]);
            $this->assertTrue($family->save());
            $headMember = FamilyMember::find()->byFamily((int) $family->id)->current()->one();
            $this->assertNotNull($headMember);
            // Seed an earlier head period, as in the existing succession regression.
            $this->assertSame(1, FamilyMember::updateAll(
                ['start_date' => '2020-01-01'], ['id' => $headMember->id]
            ));
            foreach ([$successor, $ordinary] as $resident) {
                $member = new FamilyMember([
                    'family_id' => $family->id, 'resident_id' => $resident->id,
                    'family_relationship' => FamilyRelationshipHelper::CHILD,
                    'start_date' => '2020-01-01',
                ]);
                $this->assertTrue($member->save(), json_encode($member->getErrors()));
            }
            $snapshot = static fn (): array => [
                Family::find()->withDeleted()->byId($family->id)->asArray()->one(),
                FamilyMember::find()->withDeleted()->byFamily((int) $family->id)
                    ->orderBy('id')->asArray()->all(),
            ];
            $assertLife = function (Resident $resident, int $status): void {
                $row = Resident::findOne($resident->id);
                $this->assertNotNull($row);
                $this->assertSame($status, (int) $row->life_status);
                $this->assertSame(0, (int) $row->is_deleted);
            };
            $before = $snapshot();
            $this->assertCount(3, $before[1]);
            foreach ([$ordinary, $head] as $resident) {
                $death = new Deceased(['resident_id' => $resident->id, 'death_date' => '2022-01-01']);
                $this->assertTrue($death->save(), json_encode($death->getErrors()));
                $assertLife($resident, LifeStatusHelper::DECEASED);
                $this->assertSame($before, $snapshot());

                $death->death_date = '2023-01-01';
                $this->assertTrue($death->save(), json_encode($death->getErrors()));
                $this->assertSame('2023-01-01', Deceased::findOne($death->id)->death_date);
                $assertLife($resident, LifeStatusHelper::DECEASED);
                $this->assertSame($before, $snapshot());

                $this->assertTrue($death->softDelete());
                $assertLife($resident, LifeStatusHelper::ALIVE);
                $this->assertSame($before, $snapshot());
                $this->assertTrue($death->restore(), json_encode($death->getErrors()));
                $assertLife($resident, LifeStatusHelper::DECEASED);
                $this->assertSame($before, $snapshot());
            }

            // Only the explicit succession operation may change the family history.
            $this->assertTrue($family->changeHead((int) $successor->id), json_encode($family->getErrors()));
            $after = $snapshot();
            $this->assertSame((int) $successor->id, (int) $after[0]['head_id']);
            $this->assertSame((int) $before[0]['verlock'] + 1, (int) $after[0]['verlock']);
            $this->assertSame(date('Y-m-d'), FamilyMember::findOne($headMember->id)->end_date);
            $this->assertCount(4, $after[1]);

            // Correcting or cancelling the former head's death must not undo succession.
            $death->death_date = '2024-01-01';
            $this->assertTrue($death->save(), json_encode($death->getErrors()));
            $this->assertSame($after, $snapshot());
            $this->assertTrue($death->softDelete());
            $assertLife($head, LifeStatusHelper::ALIVE);
            $this->assertSame($after, $snapshot());
            $this->assertTrue($death->restore(), json_encode($death->getErrors()));
            $assertLife($head, LifeStatusHelper::DECEASED);
            $this->assertSame($after, $snapshot());
            $assertLife($ordinary, LifeStatusHelper::DECEASED);
            $assertLife($successor, LifeStatusHelper::ALIVE);
        } finally {
            $transaction->rollBack();
        }
    }

    public function testSuccessionPreservesEarlierPeriodsAndRejectsInvalidHeads(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $a = new Resident(['resident_name' => 'Former head']);
            $b = new Resident(['resident_name' => 'Successor']);
            $c = new Resident(['resident_name' => 'Other family head']);
            foreach ([$a, $b, $c] as $resident) {
                $this->assertTrue($resident->save());
            }
            $family = new Family(['head_id' => $a->id]);
            $other = new Family(['head_id' => $c->id]);
            $this->assertTrue($family->save());
            $this->assertTrue($other->save());
            $old = FamilyMember::find()->byFamily((int) $family->id)->current()->one();
            // Seed the historical fixture without bypassing history protection in domain operations.
            $this->assertNotNull($old);
            $this->assertSame(1, FamilyMember::updateAll(
                ['start_date' => '2020-01-01'],
                ['id' => $old->id]
            ));
            $this->assertTrue($old->refresh());
            $this->assertSame('2020-01-01', $old->start_date);
            $member = new FamilyMember([
                'family_id' => $family->id,
                'resident_id' => $b->id,
                'family_relationship' => FamilyRelationshipHelper::CHILD,
                'start_date' => '2020-01-01',
            ]);
            $this->assertTrue($member->save());
            $stale = Family::find()->byId($family->id)->one();
            $before = FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all();
            $familyBefore = Family::findOne($family->id)->getAttributes();
            $this->assertFalse($family->changeHead((int) $c->id));
            $this->assertSame($before, FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all());
            $this->assertSame($familyBefore, Family::findOne($family->id)->getAttributes());
            $this->assertSame((int) $a->id, (int) Family::find()->byId($family->id)->one()->head_id);
            $this->assertNull(FamilyMember::find()->byId($old->id)->one()->end_date);

            // A header annotation must invalidate earlier head-change requests too.
            $staleHeader = Family::findOne($family->id);
            $family->notes = 'Concurrent family annotation';
            $this->assertTrue($family->save());
            $before = FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all();
            $familyBefore = Family::findOne($family->id)->getAttributes();
            $level = $transaction->getLevel();
            $this->assertFalse($staleHeader->changeHead((int) $b->id));
            $this->assertTrue($transaction->getIsActive());
            $this->assertSame($level, $transaction->getLevel());
            $this->assertNotNull(Family::findOne($family->id));
            $this->assertTrue($staleHeader->hasErrors('head_id'));
            $this->assertSame((int) $a->id, (int) $staleHeader->head_id);
            $this->assertSame($familyBefore, Family::findOne($family->id)->getAttributes());
            $this->assertSame($before, FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all());

            $death = new Deceased(['resident_id' => $a->id, 'death_date' => date('Y-m-d')]);
            $this->assertTrue($death->save());
            $version = (int) $family->verlock;
            $this->assertTrue($family->changeHead((int) $b->id));
            $this->assertSame($version + 1, (int) $family->verlock);
            $this->assertSame($version + 1, (int) $family->getOldAttribute('verlock'));
            $this->assertSame($version + 1, (int) Family::findOne($family->id)->verlock);
            $this->assertSame(date('Y-m-d'), FamilyMember::find()->byId($old->id)->one()->end_date);
            $this->assertSame(date('Y-m-d'), FamilyMember::find()->byId($member->id)->one()->end_date);
            $this->assertSame((int) $old->verlock + 1, (int) FamilyMember::findOne($old->id)->verlock);
            $this->assertSame((int) $member->verlock + 1, (int) FamilyMember::findOne($member->id)->verlock);
            $current = FamilyMember::find()->byFamily((int) $family->id)->current()->all();
            $this->assertCount(1, $current);
            $this->assertSame(0, (int) $current[0]->verlock);
            $this->assertSame((int) $b->id, (int) $current[0]->resident_id);
            $this->assertSame(FamilyRelationshipHelper::HEAD, (int) $current[0]->family_relationship);
            $familyBefore = Family::findOne($family->id)->getAttributes();
            $before = FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all();
            $this->assertFalse($stale->changeHead(null));
            $this->assertFalse($family->changeHead((int) $a->id));
            $this->assertSame((int) $b->id, (int) Family::find()->byId($family->id)->one()->head_id);
            $this->assertSame($familyBefore, Family::findOne($family->id)->getAttributes());
            $this->assertSame($before, FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all());
        } finally {
            $transaction->rollBack();
        }
    }
}
