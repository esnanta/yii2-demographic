<?php

use common\helpers\LifeStatusHelper;
use frontend\models\Dashboard;
use PHPUnit\Framework\Assert;
use tests\frontend\FunctionalTester;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('verify socioeconomic distributions, reference order and top ten reconciliation');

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
    foreach (['resident', 'education', 'occupation', 'income'] as $table) {
        $db->createCommand()->update('{{%' . $table . '}}', ['is_deleted' => 1])->execute();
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
    $educationA = $insert('education', ['title' => 'Fixture Z basic']);
    $educationB = $insert('education', ['title' => 'Fixture A advanced']);
    $educationDeleted = $insert('education', ['title' => 'Fixture deleted education', 'is_deleted' => 1]);
    $incomeHigh = $insert('income', ['title' => 'Fixture high income', 'min_amount' => 100, 'max_amount' => null]);
    $incomeZero = $insert('income', ['title' => 'Fixture zero income', 'min_amount' => 0, 'max_amount' => 0]);
    $incomeLow = $insert('income', ['title' => 'Fixture low income', 'min_amount' => 1, 'max_amount' => 99]);
    $occupationIds = [];
    for ($i = 12; $i >= 1; $i--) {
        $occupationIds[$i] = $insert('occupation', ['title' => sprintf('Fixture occupation %02d', $i)]);
    }
    $occupationDeleted = $insert('occupation', ['title' => 'Fixture deleted occupation', 'is_deleted' => 1]);
    $model = new Dashboard();
    foreach ($model->socioeconomicDistribution() as $rows) {
        Assert::assertSame(0, array_sum(array_column($rows, 'count')));
    }
    $resident = static fn (array $attributes) => $insert('resident', $attributes + [
        'resident_name' => 'Private socioeconomic fixture',
        'life_status' => LifeStatusHelper::ALIVE,
    ]);
    for ($i = 1; $i <= 12; $i++) {
        $resident(['occupation_id' => $occupationIds[$i], 'education_id' => $educationA, 'income_id' => $incomeLow]);
    }
    $resident(['occupation_id' => $occupationIds[12], 'education_id' => $educationB, 'income_id' => $incomeHigh]);
    $resident(['education_id' => $educationB, 'income_id' => $incomeZero]);
    $resident(['education_id' => $educationDeleted, 'occupation_id' => $occupationDeleted]);
    $resident(['education_id' => $educationA, 'occupation_id' => $occupationIds[1], 'income_id' => $incomeZero, 'life_status' => LifeStatusHelper::DECEASED]);
    $resident(['education_id' => $educationB, 'occupation_id' => $occupationIds[2], 'income_id' => $incomeHigh, 'is_deleted' => 1]);

    $data = $model->socioeconomicDistribution();
    $unknown = Yii::t('frontend', 'Unknown');
    Assert::assertSame(['Fixture Z basic', 'Fixture A advanced', $unknown], array_column($data['education'], 'label'));
    Assert::assertSame([12, 2, 1], array_column($data['education'], 'count'));
    Assert::assertSame(['Fixture zero income', 'Fixture low income', 'Fixture high income', $unknown], array_column($data['income'], 'label'));
    Assert::assertSame([1, 12, 1, 1], array_column($data['income'], 'count'));
    $expected = ['Fixture occupation 12'];
    for ($i = 1; $i <= 9; $i++) {
        $expected[] = sprintf('Fixture occupation %02d', $i);
    }
    $expected[] = Yii::t('frontend', 'Other occupations (remaining categories)');
    $expected[] = $unknown;
    Assert::assertSame($expected, array_column($data['occupation'], 'label'));
    Assert::assertSame([2, 1, 1, 1, 1, 1, 1, 1, 1, 1, 2, 2], array_column($data['occupation'], 'count'));
    $population = $model->summary()['population'];
    Assert::assertSame(15, $population);
    foreach ($data as $rows) {
        Assert::assertSame($population, array_sum(array_column($rows, 'count')));
    }

    $I->amOnPage(\yii\helpers\Url::to(['/site/socioeconomic']));
    $I->seeResponseCodeIs(200);
    foreach (['education', 'occupation', 'income'] as $key) {
        $I->seeElement('#dashboard-' . $key . '-chart');
    }
    Assert::assertStringNotContainsString('Private socioeconomic fixture', $I->grabPageSource());
    Assert::assertStringNotContainsString('Fixture deleted education', $I->grabPageSource());
    Assert::assertStringNotContainsString('Fixture deleted occupation', $I->grabPageSource());
} finally {
    $transaction->rollBack();
}
