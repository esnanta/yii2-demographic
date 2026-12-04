<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\models\Marriage;
use common\models\Resident;
use yii\db\StaleObjectException;

class MarriageTest extends Unit
{
    public function testMarriageValidationAndHistory(): void
    {
        $transaction = Marriage::getDb()->beginTransaction();
        try {
            $groom = new Resident(['resident_name' => 'Test groom']);
            $bride = new Resident(['resident_name' => 'Test bride']);
            $this->assertTrue($groom->save());
            $this->assertTrue($bride->save());

            $names = ['groom_name' => 'Test groom', 'bride_name' => 'Test bride'];
            $unlinked = new Marriage($names);
            $this->assertFalse($unlinked->validate());
            $this->assertTrue($unlinked->hasErrors('groom_id'));

            $selfMarriage = new Marriage($names + ['groom_id' => $groom->id, 'bride_id' => $groom->id]);
            $this->assertFalse($selfMarriage->validate());
            $this->assertTrue($selfMarriage->hasErrors('groom_id'));

            $pair = $names + ['groom_id' => $groom->id, 'bride_id' => $bride->id];
            $invalid = new Marriage($pair + ['marriage_date' => '2024-02-30']);
            $this->assertFalse($invalid->validate());
            $this->assertTrue($invalid->hasErrors('marriage_date'));

            $invalid = new Marriage($pair + ['proposal_date' => '2024-04-01', 'marriage_date' => '2024-03-01']);
            $this->assertFalse($invalid->validate());
            $this->assertTrue($invalid->hasErrors('marriage_date'));

            $invalid = new Marriage($pair + ['marriage_date' => '2024-03-01', 'divorce_date' => '2024-02-01']);
            $this->assertFalse($invalid->validate());
            $this->assertTrue($invalid->hasErrors('divorce_date'));

            $future = new Marriage($pair + ['marriage_date' => date('Y-m-d', strtotime('+1 day'))]);
            $this->assertFalse($future->validate());
            $this->assertTrue($future->hasErrors('marriage_date'));

            $proposal = new Marriage($names + ['groom_id' => $groom->id, 'proposal_date' => '2024-01-01']);
            $this->assertTrue($proposal->save());
            $this->assertFalse(Marriage::find()->byId($proposal->id)->confirmed()->exists());

            $history = new Marriage($pair + ['marriage_date' => '2024-03-01', 'divorce_date' => '2024-06-01']);
            $this->assertTrue($history->save());
            $remarriage = new Marriage($pair + ['marriage_date' => '2025-01-01']);
            $this->assertTrue($remarriage->save());
            $this->assertSame(2, (int) Marriage::find()->byResident((int) $groom->id)->confirmed('2025-02-01')->count());
            $this->assertSame(1, (int) Marriage::find()->byBride((int) $bride->id)->divorced('2025-02-01')->count());
            $this->assertFalse(Marriage::find()->byId($remarriage->id)->confirmed('2024-12-31')->exists());
            $before = Resident::findOne($groom->id)->getAttributes();
            $this->assertGreaterThan((int) $groom->verlock, (int) $before['verlock']);
            $groom->resident_name = 'Renamed groom';
            try {
                $groom->save();
                $this->fail('Expected the stale resident update to be rejected.');
            } catch (StaleObjectException $exception) {
                $this->assertSame($before, Resident::findOne($groom->id)->getAttributes());
            }

            // Start a new edit from the current persisted resident state.
            $this->assertTrue($groom->refresh());
            $groom->resident_name = 'Renamed groom';
            $this->assertTrue($groom->save());
            $this->assertSame('Test groom', Marriage::find()->byId($history->id)->one()->groom_name);

            $this->assertTrue($history->softDelete());
            $this->assertFalse(Marriage::find()->byId($history->id)->exists());
            $this->assertTrue(Marriage::find()->withDeleted()->byId($history->id)->exists());
        } finally {
            $transaction->rollBack();
        }
    }
}
