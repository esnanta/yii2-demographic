<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\FamilyRelationshipHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Province;
use common\models\Resident;
use common\models\Deceased;

class FamilyMembershipSynchronizerTest extends Unit
{
    public function testHeadChangeAndMembershipIntegrity(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $a = new Resident(['resident_name' => 'Family test A']);
            $b = new Resident(['resident_name' => 'Family test B']);
            $this->assertTrue($a->save());
            $this->assertTrue($b->save());

            $family = new Family(['head_id' => $a->id]);
            $this->assertTrue($family->save());
            $head = FamilyMember::find()->byFamily((int) $family->id)->current()->one();
            $this->assertSame((int) $a->id, (int) $head->resident_id);
            $this->assertSame(FamilyRelationshipHelper::HEAD, (int) $head->family_relationship);
            $this->assertSame(0, (int) $head->verlock);
            $this->assertFalse($head->softDelete());

            $conflict = new Family(['head_id' => $a->id]);
            $this->assertFalse($conflict->save());
            $this->assertTrue($conflict->getIsNewRecord());
            $this->assertSame(1, (int) Family::find()->andWhere(['head_id' => $a->id])->count());

            $member = new FamilyMember([
                'family_id' => $family->id, 'resident_id' => $b->id,
                'family_relationship' => FamilyRelationshipHelper::CHILD,
                'start_date' => '2020-01-01',
            ]);
            $this->assertTrue($member->save());
            $member->family_relationship = FamilyRelationshipHelper::HEAD;
            $this->assertFalse($member->save());

            $family->head_id = $b->id;
            $this->assertTrue($family->save());
            $current = FamilyMember::find()->byFamily((int) $family->id)->current()->all();
            $this->assertCount(2, $current);
            $heads = array_values(array_filter($current, static fn ($row) => (int) $row->family_relationship === FamilyRelationshipHelper::HEAD));
            $this->assertCount(1, $heads);
            $this->assertSame((int) $b->id, (int) $heads[0]->resident_id);
            $closed = FamilyMember::find()->byId($member->id)->one();
            $this->assertSame(date('Y-m-d'), $closed->end_date);
            $this->assertSame(1, (int) $closed->verlock);
            $this->assertSame(0, (int) $heads[0]->verlock);
            $former = FamilyMember::findOne($head->id);
            $this->assertSame(1, (int) $former->verlock);
            $this->assertNull($former->family_relationship);
            $this->assertNotNull($former->updated_at);
            $this->assertSame(\common\behaviors\AuditBehavior::currentActorId(),
                $former->updated_by === null ? null : (int) $former->updated_by);
            $head->notes = 'Stale annotation';
            try {
                $head->save(false);
                $this->fail('Expected stale membership annotation to be rejected.');
            } catch (\yii\db\StaleObjectException $exception) {
                $this->assertSame($former->getAttributes(), FamilyMember::findOne($head->id)->getAttributes());
            }
            $before = FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all();
            $this->assertTrue($family->save());
            $this->assertSame($before, FamilyMember::find()->byFamily((int) $family->id)->orderBy('id')->asArray()->all());

            $death = new Deceased(['resident_id' => $b->id, 'death_date' => date('Y-m-d')]);
            $this->assertTrue($death->save());
            $this->assertSame((int) $b->id, (int) Family::find()->byId($family->id)->one()->head_id);
            $attributes = $family->getAttributes();
            $oldAttributes = $family->getOldAttributes();
            $dirtyAttributes = $family->getDirtyAttributes();
            $this->assertFalse($family->softDelete());
            $this->assertTrue($family->hasErrors('head_id'));
            $this->assertSame($attributes, $family->getAttributes());
            $this->assertSame($oldAttributes, $family->getOldAttributes());
            $this->assertSame($dirtyAttributes, $family->getDirtyAttributes());
            $this->assertSame(0, (int) Family::find()->byId($family->id)->one()->is_deleted);

            $family->head_id = null;
            $this->assertTrue($family->save());
            $this->assertSame(0, (int) Family::find()->byId($family->id)->one()->is_deleted);
            $this->assertFalse(FamilyMember::find()->byFamily((int) $family->id)->current()
                ->andWhere(['family_relationship' => FamilyRelationshipHelper::HEAD])->exists());
        } finally {
            $transaction->rollBack();
        }
    }

    public function testFamilyDeletionAndRestorationPreserveHistory(): void
    {
        $transaction = Family::getDb()->beginTransaction();
        try {
            $province = new Province(['title' => 'Family lifecycle province']);
            $alternate = new Province(['title' => 'Family lifecycle alternate']);
            $resident = new Resident(['resident_name' => 'Family lifecycle resident']);
            foreach ([$province, $alternate, $resident] as $model) {
                $this->assertTrue($model->save(), json_encode($model->getErrors()));
            }
            $family = new Family(['province_id' => $province->id, 'notes' => 'Original family notes']);
            $this->assertTrue($family->save(), json_encode($family->getErrors()));
            $this->assertTrue($family->refresh());
            $member = new FamilyMember([
                'family_id' => $family->id, 'resident_id' => $resident->id,
                'family_relationship' => FamilyRelationshipHelper::CHILD,
                'start_date' => '2020-01-01', 'end_date' => '2021-01-01',
            ]);
            $this->assertTrue($member->save(), json_encode($member->getErrors()));
            $snapshot = static fn (): array => [
                Family::find()->withDeleted()->byId($family->id)->asArray()->one(),
                FamilyMember::find()->withDeleted()->byFamily((int) $family->id)->orderBy('id')->asArray()->all(),
                Resident::find()->withDeleted()->byId($resident->id)->asArray()->one(),
                Province::find()->withDeleted()->andWhere(['id' => [$province->id, $alternate->id]])
                    ->orderBy('id')->asArray()->all(),
            ];
            // Even a closed, non-deleted membership protects the family header.
            $before = $snapshot();
            $state = $family->captureAttributeState();
            $old = $family->getOldAttributes();
            $level = $transaction->getLevel();
            $this->assertFalse($family->softDelete());
            $this->assertTrue($family->hasErrors('head_id'));
            $this->assertSame($before, $snapshot());
            $this->assertSame($state, $family->captureAttributeState());
            $this->assertSame($old, $family->getOldAttributes());
            $this->assertSame($level, $transaction->getLevel());

            $this->assertTrue($member->softDelete());
            $this->assertTrue($family->softDelete());
            $this->assertTrue($province->softDelete());
            $family->province_id = $alternate->id;
            $family->head_id = $resident->id;
            $family->notes = 'Unsaved family correction';
            $before = $snapshot();
            $state = $family->captureAttributeState();
            $old = $family->getOldAttributes();
            $this->assertFalse($family->restore());
            $this->assertTrue($family->hasErrors('province_id'));
            $this->assertSame($before, $snapshot());
            $this->assertSame($state, $family->captureAttributeState());
            $this->assertSame($old, $family->getOldAttributes());
            $this->assertSame($level, $transaction->getLevel());

            $this->assertTrue($province->restore());
            $stale = Family::find()->deleted()->byId($family->id)->one();
            $this->assertNotNull($stale);
            $before = $snapshot();
            $this->assertTrue($family->restore(), json_encode($family->getErrors()));
            $this->assertFalse($family->hasErrors());
            $after = $snapshot();
            foreach (['id', 'uuid', 'province_id', 'head_id', 'notes', 'created_at', 'created_by'] as $field) {
                $this->assertSame($before[0][$field], $after[0][$field]);
            }
            $this->assertSame((int) $before[0]['verlock'] + 1, (int) $family->verlock);
            $this->assertSame(0, (int) $family->is_deleted);
            $this->assertNull($family->deleted_at);
            $this->assertNull($family->deleted_by);
            $this->assertSame([], $family->getDirtyAttributes());
            $this->assertSame($family->getAttributes(), Family::findOne($family->id)->getAttributes());
            $this->assertSame(array_slice($before, 1), array_slice($after, 1));
            $this->assertSame($level, $transaction->getLevel());
            $this->assertFalse($family->restore());
            $this->assertTrue($family->softDelete());
            $before = $snapshot();
            $this->assertFalse($stale->restore());
            $this->assertSame($before, $snapshot());
            $this->assertTrue($family->restore());
            $this->assertSame($before[1], $snapshot()[1]);
        } finally {
            $transaction->rollBack();
        }
    }
}
