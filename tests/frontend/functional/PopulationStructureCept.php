<?php

use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\helpers\SexCodeHelper;
use frontend\models\Dashboard;
use PHPUnit\Framework\Assert;
use tests\frontend\FunctionalTester;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('verify population age and marital status aggregates');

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
    $db->createCommand()->update('{{%resident}}', ['is_deleted' => 1])->execute();
    $model = new Dashboard();
    $asOf = new DateTimeImmutable('2026-06-15');
    $empty = $model->populationStructure($asOf);
    Assert::assertCount(16, $empty['pyramid']);
    Assert::assertSame(0, array_sum($empty['ageGroups']));
    Assert::assertSame(0, array_sum(array_column($empty['marital'], 'count')));
    Assert::assertSame(0, $empty['unknownAge']);

    $male = SexCodeHelper::MALE;
    $female = SexCodeHelper::FEMALE;
    $never = MaritalStatusHelper::NEVER_MARRIED;
    $married = MaritalStatusHelper::MARRIED;
    $widowed = MaritalStatusHelper::WIDOWED;
    $rows = [
        ['2026-06-15', $male, $never, LifeStatusHelper::ALIVE, 0],
        ['2011-06-16', $female, $never, LifeStatusHelper::ALIVE, 0],
        ['2011-06-15', $male, $never, LifeStatusHelper::ALIVE, 0],
        ['1961-06-16', $female, $married, LifeStatusHelper::ALIVE, 0],
        ['1961-06-15', $male, $married, LifeStatusHelper::ALIVE, 0],
        ['1951-06-15', $female, $widowed, LifeStatusHelper::ALIVE, 0],
        ['2000-01-01', null, null, LifeStatusHelper::ALIVE, 0],
        [null, $male, null, LifeStatusHelper::ALIVE, 0],
        ['2026-06-16', $female, 99, LifeStatusHelper::ALIVE, 0],
        ['1990-01-01', $male, $married, LifeStatusHelper::DECEASED, 0],
        ['1990-01-01', $male, $married, LifeStatusHelper::ALIVE, 1],
    ];
    foreach ($rows as [$birth, $sex, $status, $life, $deleted]) {
        $hex = bin2hex(random_bytes(16));
        $db->createCommand()->insert('{{%resident}}', [
            'resident_name' => 'Private population structure fixture',
            'birth_date' => $birth, 'sex_code' => $sex, 'marital_status' => $status,
            'life_status' => $life, 'is_deleted' => $deleted,
            'created_at' => '2026-06-15 00:00:00',
            'uuid' => substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4)
                . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20),
        ])->execute();
    }
    $structure = $model->populationStructure($asOf);
    $pyramid = array_column($structure['pyramid'], null, 'label');
    Assert::assertSame(1, $pyramid['0–4']['male']);
    Assert::assertSame(1, $pyramid['10–14']['female']);
    Assert::assertSame(1, $pyramid['15–19']['male']);
    Assert::assertSame(1, $pyramid['60–64']['female']);
    Assert::assertSame(1, $pyramid['65–69']['male']);
    Assert::assertSame(1, $pyramid['75+']['female']);
    Assert::assertSame(['0–14' => 2, '15–64' => 3, '65+' => 2], $structure['ageGroups']);
    Assert::assertSame(2, $structure['unknownAge']);
    Assert::assertSame(1, $structure['unknownPyramidSex']);
    Assert::assertSame([3, 2, 0, 1, 3], array_column($structure['marital'], 'count'));
    $population = $model->summary($asOf)['population'];
    Assert::assertSame($population, array_sum($structure['ageGroups']) + $structure['unknownAge']);
    Assert::assertSame($population, array_sum(array_column($structure['marital'], 'count')));
    Assert::assertSame($population, array_sum(array_column($structure['pyramid'], 'male'))
        + array_sum(array_column($structure['pyramid'], 'female'))
        + $structure['unknownAge'] + $structure['unknownPyramidSex']);

    $I->amOnPage(\yii\helpers\Url::to(['/site/population']));
    $I->seeResponseCodeIs(200);
    foreach (['pyramid', 'age', 'marital'] as $chart) {
        $I->seeElement('#dashboard-' . $chart . '-chart');
    }
    Assert::assertStringNotContainsString('Private population structure fixture', $I->grabPageSource());
} finally {
    $transaction->rollBack();
}
