<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\FamilyRelationshipHelper;
use common\models\Deceased;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;

class FamilyHeadSuccessionTest extends Unit
{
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
