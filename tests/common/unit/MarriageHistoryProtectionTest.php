<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\MaritalStatusHelper;
use common\models\Marriage;
use common\models\Resident;

class MarriageHistoryProtectionTest extends Unit
{
    public function testProgressiveHistoryProtection(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $a = $this->resident('History groom');
            $b = $this->resident('Original bride');
            $c = $this->resident('Replacement bride');
            $marriage = new Marriage([
                'groom_id' => $a->id, 'bride_id' => $b->id,
                'groom_name' => 'History groom', 'bride_name' => 'Original bride',
                'proposal_date' => '2020-01-01', 'proposal_place' => 'Original place',
            ]);
            $this->assertTrue($marriage->save());
            $this->assertTrue($marriage->refresh());
            $ids = [$a->id, $b->id, $c->id];
            $snapshot = static fn (): array => [
                Marriage::find()->withDeleted()->byId($marriage->id)->asArray()->one(),
                Resident::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all(),
            ];
            $this->reject($marriage, ['divorce_date' => '2021-01-01'], $snapshot);
            $marriage->bride_id = $c->id;
            $marriage->bride_name = 'Replacement bride';
            $marriage->proposal_place = 'Corrected proposal';
            $marriage->engagement_date = '2020-02-01';
            $this->assertTrue($marriage->save(), json_encode($marriage->getErrors()));
            $stale = Marriage::findOne($marriage->id);
            $marriage->marriage_date = '2020-03-01';
            $this->assertTrue($marriage->save(), json_encode($marriage->getErrors()));
            $this->assertSame(MaritalStatusHelper::MARRIED, (int) Resident::findOne($a->id)->marital_status);
            $this->assertSame(MaritalStatusHelper::MARRIED, (int) Resident::findOne($c->id)->marital_status);
            $this->assertNull(Resident::findOne($b->id)->marital_status);
            $staleBefore = $snapshot();
            $stale->bride_id = $b->id;
            $this->assertFalse($stale->save(false));
            $this->assertSame($staleBefore, $snapshot());

            foreach ([
                'groom_id' => $b->id, 'bride_id' => $b->id,
                'groom_name' => 'Changed groom', 'bride_name' => 'Changed bride',
                'proposal_date' => '2019-01-01', 'proposal_place' => 'Changed proposal',
                'engagement_date' => '2020-01-15', 'engagement_place' => 'Changed engagement',
                'marriage_date' => '2020-03-02', 'divorce_date' => '2021-01-01',
            ] as $attribute => $value) {
                $this->reject($marriage, [$attribute => $value, 'notes' => 'Mixed forged notes'], $snapshot);
            }
            $this->reject($marriage, ['marriage_date' => null], $snapshot);
            $this->reject($marriage, ['groom_id' => ['invalid']], $snapshot);
            $marriage->reception_date = '2020-04-01';
            $marriage->reception_place = 'Reception venue';
            $this->assertTrue($marriage->save());
            $this->assertSame('2020-04-01', Marriage::findOne($marriage->id)->reception_date);
            $this->assertTrue($marriage->divorce('2021-01-01'), json_encode($marriage->getErrors()));
            foreach (['divorce_date' => null, 'marriage_date' => null,
                'reception_date' => '2020-04-02', 'reception_place' => 'Changed venue',
                'bride_id' => $b->id] as $attribute => $value) {
                $this->reject($marriage, [$attribute => $value], $snapshot);
            }
            $before = $snapshot();
            $marriage->notes = 'Updated historical notes';
            $this->assertTrue($marriage->save());
            $after = $snapshot();
            $this->assertSame('Updated historical notes', $after[0]['notes']);
            $this->assertSame((int) $before[0]['verlock'] + 1, (int) $after[0]['verlock']);
            foreach (['notes', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
                unset($before[0][$attribute], $after[0][$attribute]);
            }
            $this->assertSame($before, $after);
            $this->assertSame(MaritalStatusHelper::DIVORCED, (int) Resident::findOne($a->id)->marital_status);

            $history = new Marriage([
                'groom_id' => $b->id, 'groom_name' => 'Original bride',
                'bride_name' => 'External spouse', 'divorce_date' => '2022-01-01',
            ]);
            $this->assertTrue($history->save());
            $this->assertTrue($history->refresh());
            $history->marriage_date = '2020-01-01';
            $this->assertFalse($history->save(false));
            $this->assertNull(Marriage::findOne($history->id)->marriage_date);
        } finally {
            $transaction->rollBack();
        }
    }

    private function resident(string $name): Resident
    {
        $resident = new Resident(['resident_name' => $name]);
        $this->assertTrue($resident->save());
        return $resident;
    }

    private function reject(Marriage $marriage, array $changes, callable $snapshot): void
    {
        $before = $snapshot();
        foreach ([true, false] as $validate) {
            $marriage->setAttributes($changes, false);
            $this->assertFalse($marriage->save($validate));
            $this->assertTrue($marriage->hasErrors(array_key_first($changes)));
            $this->assertSame($before, $snapshot());
            $this->assertTrue($marriage->refresh());
        }
    }
}
