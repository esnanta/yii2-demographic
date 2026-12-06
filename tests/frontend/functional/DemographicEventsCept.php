<?php

use common\helpers\LifeStatusHelper;
use frontend\models\Dashboard;
use PHPUnit\Framework\Assert;
use tests\frontend\FunctionalTester;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('verify five-year demographic event trends and KPI reconciliation');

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
    foreach (['marriage', 'deceased'] as $table) {
        $db->createCommand()->update('{{%' . $table . '}}', ['is_deleted' => 1])->execute();
    }
    $model = new Dashboard();
    $date = new DateTimeImmutable('2026-06-15');
    $empty = $model->eventTrends($date);
    Assert::assertSame([2022, 2023, 2024, 2025, 2026], array_column($empty, 'year'));
    foreach (['marriages', 'divorces', 'deaths'] as $key) {
        Assert::assertSame([0, 0, 0, 0, 0], array_column($empty, $key));
    }

    $insert = static function (string $table, array $attributes) use ($db): int {
        $hex = bin2hex(random_bytes(16));
        $db->createCommand()->insert('{{%' . $table . '}}', $attributes + [
            'created_at' => '2026-06-15 00:00:00',
            'uuid' => substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4)
                . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20),
        ])->execute();
        return (int) $db->getLastInsertID();
    };
    $death = static function (string $date, int $deleted = 0) use ($insert): int {
        $id = $insert('resident', [
            'resident_name' => 'Private demographic event fixture',
            'life_status' => LifeStatusHelper::DECEASED,
        ]);
        $insert('deceased', ['resident_id' => $id, 'death_date' => $date, 'is_deleted' => $deleted]);
        return $id;
    };
    $dead = $death('2024-05-01');
    $death('2021-12-31');
    $death('2022-01-01');
    $death('2026-06-15');
    $death('2026-06-16');
    $death('2026-01-01', 1);
    $marriage = static fn (array $attributes) => $insert('marriage', $attributes + [
        'groom_name' => 'Private event groom', 'bride_name' => 'Private event bride',
    ]);
    $marriage(['marriage_date' => '2021-12-31', 'divorce_date' => '2022-01-01']);
    $marriage(['marriage_date' => '2022-01-01', 'groom_id' => $dead]);
    $marriage(['marriage_date' => '2024-12-31', 'divorce_date' => '2026-01-01']);
    $marriage(['marriage_date' => '2026-06-15', 'divorce_date' => '2026-06-15']);
    $marriage(['marriage_date' => '2026-06-16', 'divorce_date' => '2026-06-17']);
    $marriage(['marriage_date' => '2025-01-01', 'divorce_date' => '2026-06-15', 'is_deleted' => 1]);
    $marriage(['proposal_date' => '2025-01-01', 'engagement_date' => '2025-02-01']);

    $trends = $model->eventTrends($date);
    Assert::assertSame([2022, 2023, 2024, 2025, 2026], array_column($trends, 'year'));
    Assert::assertSame([1, 0, 1, 0, 1], array_column($trends, 'marriages'));
    Assert::assertSame([1, 0, 0, 0, 2], array_column($trends, 'divorces'));
    Assert::assertSame([1, 0, 1, 0, 1], array_column($trends, 'deaths'));
    $summary = $model->summary($date);
    foreach (['marriages', 'divorces', 'deaths'] as $key) {
        Assert::assertSame($summary[$key], $trends[4][$key]);
    }

    $rollover = $model->eventTrends(new DateTimeImmutable('2027-01-01'));
    Assert::assertSame([2023, 2024, 2025, 2026, 2027], array_column($rollover, 'year'));
    Assert::assertSame([0, 1, 0, 2, 0], array_column($rollover, 'marriages'));
    Assert::assertSame([0, 0, 0, 3, 0], array_column($rollover, 'divorces'));
    Assert::assertSame([0, 1, 0, 2, 0], array_column($rollover, 'deaths'));

    $I->amOnPage(Yii::$app->homeUrl);
    $I->seeResponseCodeIs(200);
    $I->seeElement('#dashboard-marriage-trend-chart');
    $I->seeElement('#dashboard-mortality-trend-chart');
    Assert::assertStringNotContainsString('Private event groom', $I->grabPageSource());
    Assert::assertStringNotContainsString('Private event bride', $I->grabPageSource());
    Assert::assertStringNotContainsString('Private demographic event fixture', $I->grabPageSource());
} finally {
    $transaction->rollBack();
}
