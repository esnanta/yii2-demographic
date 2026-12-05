<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Income;

class IncomeTest extends Unit
{
    public function testRestoreValidatesPersistedIncomeRange(): void
    {
        $transaction = Income::getDb()->beginTransaction();
        try {
            // Existing seed ranges can cover the entire nonnegative domain.
            // Isolate synthetic ranges within this rollback-only test transaction.
            foreach (Income::find()->all() as $record) {
                Income::updateAll(['is_deleted' => 1], ['id' => $record->id]);
            }
            $snapshot = static fn (): array => Income::find()->withDeleted()->orderBy('id')->asArray()->all();

            foreach ([[100, 200, 200, 300], [100, 200, 50, 100], [100, null, 500, 600],
                [100, 200, 50, null]] as [$min, $max, $otherMin, $otherMax]) {
                $income = new Income([
                    'title' => 'Income restore original', 'min_amount' => $min, 'max_amount' => $max,
                ]);
                $this->assertTrue($income->save(), json_encode($income->getErrors()));
                $this->assertTrue($income->softDelete());
                $other = new Income([
                    'title' => 'Income restore conflict', 'min_amount' => $otherMin, 'max_amount' => $otherMax,
                ]);
                $this->assertTrue($other->save(), json_encode($other->getErrors()));

                $before = $snapshot();
                $income->min_amount = 0;
                $income->max_amount = 0;
                $income->title = 'Unsaved income correction';
                $state = $income->captureAttributeState();
                $old = $income->getOldAttributes();
                $this->assertFalse($income->restore());
                $this->assertTrue($income->hasErrors('min_amount'));
                $this->assertSame($before, $snapshot());
                $this->assertSame($state, $income->captureAttributeState());
                $this->assertSame($old, $income->getOldAttributes());

                $this->assertTrue($other->softDelete());
                $neighbor = new Income([
                    'title' => 'Income restore adjacent', 'min_amount' => 0, 'max_amount' => $min - 1,
                ]);
                $this->assertTrue($neighbor->save(), json_encode($neighbor->getErrors()));
                $stale = Income::find()->deleted()->byId($income->id)->one();
                $this->assertNotNull($stale);
                $previous = $stale->getAttributes();
                $this->assertTrue($income->restore(), json_encode($income->getErrors()));
                $this->assertFalse($income->hasErrors());
                $this->assertSame($min, (int) $income->min_amount);
                $this->assertSame($max, $income->max_amount === null ? null : (int) $income->max_amount);
                foreach (['id', 'uuid', 'title', 'created_at', 'created_by'] as $attribute) {
                    $this->assertSame($previous[$attribute], $income->$attribute);
                }
                $this->assertSame((int) $previous['verlock'] + 1, (int) $income->verlock);
                $this->assertSame(0, (int) $income->is_deleted);
                $this->assertNull($income->deleted_at);
                $this->assertNull($income->deleted_by);
                $this->assertSame([], $income->getDirtyAttributes());
                $this->assertSame($income->getAttributes(), Income::findOne($income->id)->getAttributes());
                $this->assertSame(1, (int) Income::find()->byAmount($min)->count());
                $this->assertSame(1, (int) Income::find()->byAmount($min - 1)->count());
                $this->assertTrue($income->softDelete());
                $before = $snapshot();
                $this->assertFalse($stale->restore());
                $this->assertSame($before, $snapshot());
                $this->assertTrue($neighbor->softDelete());
            }
        } finally {
            $transaction->rollBack();
        }
    }
}
