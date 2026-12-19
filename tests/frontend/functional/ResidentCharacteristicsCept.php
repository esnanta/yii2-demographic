<?php

use common\helpers\BloodTypeHelper;
use common\helpers\LifeStatusHelper;
use frontend\models\Dashboard;
use PHPUnit\Framework\Assert;
use tests\frontend\FunctionalTester;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('verify resident characteristics and overlapping disability counts');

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
    foreach (['resident_disability', 'resident', 'religion', 'nationality', 'disability'] as $table) {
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
    $religion = $insert('religion', ['title' => 'Fixture religion']);
    $religionDeleted = $insert('religion', ['title' => 'Fixture inactive religion', 'is_deleted' => 1]);
    $nationality = $insert('nationality', ['title' => 'Fixture nationality']);
    $nationalityDeleted = $insert('nationality', ['title' => 'Fixture inactive nationality', 'is_deleted' => 1]);
    $typeA = $insert('disability', ['title' => 'Fixture disability A']);
    $typeB = $insert('disability', ['title' => 'Fixture disability B']);
    $typeC = $insert('disability', ['title' => 'Fixture disability C']);
    $typeDeleted = $insert('disability', ['title' => 'Fixture inactive disability', 'is_deleted' => 1]);
    $model = new Dashboard();
    $empty = $model->residentCharacteristics();
    foreach (['religion', 'blood', 'nationality', 'disability'] as $key) {
        Assert::assertSame(0, array_sum(array_column($empty[$key], 'count')));
    }
    Assert::assertSame(0, $empty['disabilityTotal']);

    $resident = static fn (array $attributes) => $insert('resident', $attributes + [
        'resident_name' => 'Private characteristics fixture',
        'life_status' => LifeStatusHelper::ALIVE,
    ]);
    $one = $resident(['religion_id' => $religion, 'nationality_id' => $nationality, 'blood_type' => BloodTypeHelper::A]);
    $two = $resident(['religion_id' => $religion, 'nationality_id' => $nationality, 'blood_type' => BloodTypeHelper::A_POSITIVE]);
    $three = $resident(['religion_id' => $religionDeleted, 'nationality_id' => $nationalityDeleted, 'blood_type' => BloodTypeHelper::UNKNOWN]);
    $four = $resident([]);
    $five = $resident(['blood_type' => 99]);
    $dead = $resident(['religion_id' => $religion, 'nationality_id' => $nationality, 'blood_type' => BloodTypeHelper::A, 'life_status' => LifeStatusHelper::DECEASED]);
    $deleted = $resident(['religion_id' => $religion, 'nationality_id' => $nationality, 'blood_type' => BloodTypeHelper::A, 'is_deleted' => 1]);

    $link = static fn (int $residentId, int $typeId, int $deleted = 0) =>
        $insert('resident_disability', ['resident_id' => $residentId, 'disability_id' => $typeId, 'is_deleted' => $deleted]);
    $link($one, $typeA);
    $link($one, $typeB);
    $link($two, $typeA);
    $link($three, $typeDeleted);
    $link($four, $typeB, 1);
    $link($dead, $typeA);
    $link($deleted, $typeB);

    $data = $model->residentCharacteristics();
    $unknown = Yii::t('frontend', 'Unknown');
    Assert::assertSame(['Fixture religion', $unknown], array_column($data['religion'], 'label'));
    Assert::assertSame([2, 3], array_column($data['religion'], 'count'));
    Assert::assertSame(['Fixture nationality', $unknown], array_column($data['nationality'], 'label'));
    Assert::assertSame([2, 3], array_column($data['nationality'], 'count'));
    Assert::assertCount(13, $data['blood']);
    $blood = array_column($data['blood'], 'count', 'label');
    Assert::assertSame(1, $blood[BloodTypeHelper::getLabel(BloodTypeHelper::A)]);
    Assert::assertSame(1, $blood[BloodTypeHelper::getLabel(BloodTypeHelper::A_POSITIVE)]);
    Assert::assertSame(3, $blood[$unknown]);
    Assert::assertSame(['Fixture disability A', 'Fixture disability B', 'Fixture disability C'], array_column($data['disability'], 'label'));
    Assert::assertSame([2, 1, 0], array_column($data['disability'], 'count'));
    Assert::assertSame(2, $data['disabilityTotal']);
    $population = $model->summary()['population'];
    Assert::assertSame(5, $population);
    foreach (['religion', 'blood', 'nationality'] as $key) {
        Assert::assertSame($population, array_sum(array_column($data[$key], 'count')));
    }

    $I->amOnPage(\yii\helpers\Url::to(['/site/socioeconomic']));
    $I->seeResponseCodeIs(200);
    foreach (['religion', 'blood', 'nationality', 'disability', 'education', 'occupation', 'income'] as $key) {
        $I->seeElement('#dashboard-' . $key . '-chart');
    }
    Assert::assertStringNotContainsString('Private characteristics fixture', $I->grabPageSource());
    Assert::assertStringNotContainsString('Fixture inactive disability', $I->grabPageSource());
} finally {
    $transaction->rollBack();
}
