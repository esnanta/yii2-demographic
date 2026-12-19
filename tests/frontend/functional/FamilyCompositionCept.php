<?php

use common\helpers\LifeStatusHelper;
use frontend\models\Dashboard;
use PHPUnit\Framework\Assert;
use tests\frontend\FunctionalTester;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('verify family size distribution and summary reconciliation');

$db = Yii::$app->db;
if ($db->dsn !== env('TEST_DB_DSN')
    || !preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $db->dsn, $testMatch)
    || !preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', env('DB_DSN'), $developmentMatch)
    || strcasecmp($testMatch[1], $developmentMatch[1]) === 0
    || $db->createCommand('SELECT DATABASE()')->queryScalar() !== $testMatch[1]) {
    throw new RuntimeException('A separate test database is required.');
}
$transaction = $db->beginTransaction();
try {
    foreach (['family_member', 'family', 'resident'] as $table) {
        $db->createCommand()->update('{{%' . $table . '}}', ['is_deleted' => 1])->execute();
    }
    $model = new Dashboard();
    $date = new DateTimeImmutable('2026-06-15');
    $empty = $model->familyComposition($date);
    Assert::assertSame(0, $empty['familyCount']);
    Assert::assertSame(0, $empty['memberCount']);
    Assert::assertNull($empty['averageFamilySize']);
    Assert::assertSame(['1', '2', '3', '4', '5', '6', '7+'], array_column($empty['distribution'], 'label'));
    Assert::assertSame(0, array_sum(array_column($empty['distribution'], 'count')));

    $insert = static function (string $table, array $attributes) use ($db): int {
        $hex = bin2hex(random_bytes(16));
        $db->createCommand()->insert('{{%' . $table . '}}', $attributes + [
            'created_at' => '2026-06-15 00:00:00',
            'uuid' => substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4)
                . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20),
        ])->execute();
        return (int) $db->getLastInsertID();
    };
    $resident = static fn (array $attributes = []) => $insert('resident', $attributes + [
        'resident_name' => 'Private family composition fixture',
        'life_status' => LifeStatusHelper::ALIVE,
    ]);
    $member = static fn (int $familyId, int $residentId, array $attributes = []) =>
        $insert('family_member', $attributes + ['family_id' => $familyId, 'resident_id' => $residentId]);

    $emptyFamily = $insert('family', ['address' => 'Private family composition address']);
    $zero = $model->familyComposition($date);
    Assert::assertSame(1, $zero['familyCount']);
    Assert::assertSame(0.0, $zero['averageFamilySize']);
    Assert::assertSame(['0', '1', '2', '3', '4', '5', '6', '7+'], array_column($zero['distribution'], 'label'));
    Assert::assertSame([1, 0, 0, 0, 0, 0, 0, 0], array_column($zero['distribution'], 'count'));

    $families = [];
    foreach ([1, 2, 3, 4, 5, 6, 7, 9] as $size) {
        $families[$size] = $insert('family', []);
        for ($i = 0; $i < $size; $i++) {
            $id = $resident();
            $member($families[$size], $id, ['start_date' => '2026-06-15']);
            if ($size === 1) {
                // Legacy duplicate membership must not inflate size.
                $member($families[$size], $id);
            }
        }
    }
    $excluded = $resident();
    $member($families[1], $excluded, ['start_date' => '2026-06-16']);
    $member($families[2], $excluded, ['end_date' => '2026-06-15']);
    $member($emptyFamily, $excluded, ['is_deleted' => 1]);
    $member($emptyFamily, $resident(['life_status' => LifeStatusHelper::DECEASED]));
    $member($emptyFamily, $resident(['is_deleted' => 1]));
    $deletedFamily = $insert('family', ['is_deleted' => 1]);
    $member($deletedFamily, $excluded);

    $data = $model->familyComposition($date);
    Assert::assertSame(['0', '1', '2', '3', '4', '5', '6', '7+'], array_column($data['distribution'], 'label'));
    Assert::assertSame([1, 1, 1, 1, 1, 1, 1, 2], array_column($data['distribution'], 'count'));
    Assert::assertSame(9, $data['familyCount']);
    Assert::assertSame(37, $data['memberCount']);
    Assert::assertSame(37 / 9, $data['averageFamilySize']);
    $summary = $model->summary($date);
    $page = $model->dashboardData($date);
    Assert::assertSame($summary, $page['summary']);
    Assert::assertSame($data, $page['familyComposition']);
    Assert::assertSame($summary['families'], array_sum(array_column($data['distribution'], 'count')));
    Assert::assertSame($summary['families'], $data['familyCount']);
    Assert::assertSame($summary['averageFamilySize'], $data['averageFamilySize']);
    // The same future membership becomes current the next day.
    $next = $model->familyComposition(new DateTimeImmutable('2026-06-16'));
    Assert::assertSame(38, $next['memberCount']);
    Assert::assertSame([1, 0, 2, 1, 1, 1, 1, 2], array_column($next['distribution'], 'count'));

    $I->amOnPage(\yii\helpers\Url::to(['/site/population']));
    $I->seeResponseCodeIs(200);
    $I->seeElement('#dashboard-family-size-chart');
    Assert::assertStringNotContainsString('Private family composition fixture', $I->grabPageSource());
    Assert::assertStringNotContainsString('Private family composition address', $I->grabPageSource());
} finally {
    $transaction->rollBack();
}
