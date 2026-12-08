<?php

use frontend\models\Dashboard;
use PHPUnit\Framework\Assert;
use tests\frontend\FunctionalTester;
use yii\db\Query;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('verify integrated public dashboard against deterministic dummy migrations');

$db = Yii::$app->db;
if ($db->dsn !== env('TEST_DB_DSN')
    || !preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', $db->dsn, $testMatch)
    || !preg_match('/(?:^mysql:|;)dbname=([^;]+)/i', env('DB_DSN'), $developmentMatch)
    || strcasecmp($testMatch[1], $developmentMatch[1]) === 0
    || $db->createCommand('SELECT DATABASE()')->queryScalar() !== $testMatch[1]) {
    throw new RuntimeException('A separate test database is required.');
}
require_once Yii::getAlias('@common/migrations/project/dummy/m261205_190000_seed_dummy_households.php');
require_once Yii::getAlias('@common/migrations/project/dummy/m261205_190100_seed_dummy_events.php');
$transaction = $db->beginTransaction();
try {
    foreach (['resident_disability', 'family_member', 'marriage', 'deceased', 'family', 'resident'] as $table) {
        Assert::assertFalse((new Query())->from('{{%' . $table . '}}')
            ->where(['like', 'uuid', 'f7d20261-2050-4d00-8000-%', false])->exists($db),
            'The dedicated test database must not contain an installed dummy dataset.');
        $db->createCommand()->update('{{%' . $table . '}}', ['is_deleted' => 1])->execute();
    }
    if (!(new Query())->from('{{%user}}')->where(['id' => 1])->exists($db)) {
        $fixture = require Yii::getAlias('@tests/common/fixtures/data/user.php');
        $db->createCommand()->insert('{{%user}}', $fixture[0])->execute();
    }
    $households = new \m261205_190000_seed_dummy_households(['db' => $db]);
    $events = new \m261205_190100_seed_dummy_events(['db' => $db]);
    foreach ([$households, $events] as $migration) {
        ob_start();
        try {
            $result = $migration->up();
        } finally {
            $output = ob_get_clean();
        }
        Assert::assertNull($result, $output);
    }
    $data = (new Dashboard())->dashboardData(new DateTimeImmutable('2026-12-06'));
    $summary = $data['summary'];
    Assert::assertSame(180, $summary['population']);
    Assert::assertSame(50, $summary['families']);
    Assert::assertSame(3.6, $summary['averageFamilySize']);
    Assert::assertSame(180, $data['familyComposition']['memberCount']);
    Assert::assertSame(50, array_sum(array_column($data['familyComposition']['distribution'], 'count')));
    Assert::assertSame(200, (int) (new Query())->from('{{%resident}}')->where(['is_deleted' => 0])->count('*', $db));
    Assert::assertSame(60, (int) (new Query())->from('{{%marriage}}')->where(['is_deleted' => 0])->count('*', $db));
    Assert::assertSame(55, (int) (new Query())->from('{{%marriage}}')->where(['is_deleted' => 0])->andWhere(['not', ['marriage_date' => null]])->count('*', $db));
    Assert::assertSame(20, (int) (new Query())->from('{{%resident_disability}}')->where(['is_deleted' => 0])->count('*', $db));
    Assert::assertSame([2022, 2023, 2024, 2025, 2026], array_column($data['eventTrends'], 'year'));
    Assert::assertSame([5, 0, 0, 0, 0], array_column($data['eventTrends'], 'marriages'));
    Assert::assertSame([0, 5, 0, 0, 0], array_column($data['eventTrends'], 'divorces'));
    $expectedDeaths = array_fill_keys(range(2022, 2026), 0);
    $deathDates = (new Query())->select('death_date')->from('{{%deceased}}')->where(['is_deleted' => 0])->column($db);
    Assert::assertCount(20, $deathDates);
    foreach ($deathDates as $date) {
        $year = (int) substr($date, 0, 4);
        if (isset($expectedDeaths[$year]) && $date <= '2026-12-06') {
            $expectedDeaths[$year]++;
        }
    }
    Assert::assertSame(array_values($expectedDeaths), array_column($data['eventTrends'], 'deaths'));
    foreach (['marriages', 'divorces', 'deaths'] as $key) {
        Assert::assertSame($summary[$key], $data['eventTrends'][4][$key]);
    }
    foreach (['socioeconomic', 'characteristics'] as $section) {
        foreach ($data[$section] as $key => $rows) {
            if (in_array($key, ['disability', 'disabilityTotal'], true)) {
                continue;
            }
            Assert::assertSame(180, array_sum(array_column($rows, 'count')));
        }
    }
    $livingDisabilityCount = (new Query())->from(['rd' => '{{%resident_disability}}'])
        ->innerJoin(['r' => '{{%resident}}'], '[[r.id]] = [[rd.resident_id]]')
        ->where(['rd.is_deleted' => 0, 'r.is_deleted' => 0, 'r.life_status' => 1])
        ->count('DISTINCT [[rd.resident_id]]', $db);
    Assert::assertSame((int) $livingDisabilityCount, $data['characteristics']['disabilityTotal']);

    $pages = [
        'index' => ['marriage-trend', 'mortality-trend'],
        'population' => ['pyramid', 'age', 'marital', 'family-size'],
        'socioeconomic' => ['education', 'occupation', 'income', 'religion', 'nationality', 'blood', 'disability'],
    ];
    $allCharts = array_merge(...array_values($pages));
    $source = '';
    foreach ($pages as $action => $charts) {
        $I->amOnPage(\yii\helpers\Url::to(['/site/' . $action]));
        $I->seeResponseCodeIs(200);
        foreach ($charts as $key) {
            $I->seeElement('#dashboard-' . $key . '-chart');
        }
        foreach (array_diff($allCharts, $charts) as $key) {
            $I->dontSeeElement('#dashboard-' . $key . '-chart');
        }
        $I->dontSeeElement('main form');
        $I->dontSeeElement('main a[href]');
        $source .= $I->grabPageSource();
    }
    foreach (['resident', 'family'] as $table) {
        $columns = $table === 'resident' ? ['uuid', 'identity_number', 'resident_name'] : ['uuid', 'family_register_number', 'address'];
        $rows = (new Query())->select($columns)->from('{{%' . $table . '}}')->where(['is_deleted' => 0])->all($db);
        foreach ($rows as $row) {
            foreach ($row as $value) {
                if ($value !== null && strlen((string) $value) >= 8) {
                    Assert::assertStringNotContainsString((string) $value, $source);
                    Assert::assertStringNotContainsString(\yii\helpers\Html::encode($value), $source);
                }
            }
        }
    }
} finally {
    $transaction->rollBack();
}
