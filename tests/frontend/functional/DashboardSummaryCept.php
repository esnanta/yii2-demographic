<?php

use common\helpers\LifeStatusHelper;
use common\helpers\SexCodeHelper;
use frontend\models\Dashboard;
use frontend\services\DemographicNarrativeService;
use PHPUnit\Framework\Assert;
use tests\frontend\FunctionalTester;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('verify public demographic summary counts and date boundaries');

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
    // Isolate existing rows in a rollback-only test transaction.
    foreach (['family_member', 'marriage', 'deceased', 'family', 'resident'] as $table) {
        $db->createCommand()->update('{{%' . $table . '}}', ['is_deleted' => 1])->execute();
    }
    $model = new Dashboard();
    $date = new DateTimeImmutable('2026-06-15');
    $empty = $model->summary($date);
    foreach (['population', 'families', 'male', 'female', 'unknownSex', 'marriages', 'divorces', 'deaths'] as $key) {
        Assert::assertSame(0, $empty[$key]);
    }
    Assert::assertNull($empty['averageFamilySize']);
    $emptyIndicators = $model->overviewData($date)['indicators'];
    foreach (['sexRatio', 'productiveAgeShare', 'dependencyRatio', 'childShare', 'olderShare', 'agingIndex'] as $key) {
        Assert::assertNull($emptyIndicators[$key]);
    }
    Assert::assertSame(0, $emptyIndicators['knownAge']);
    Assert::assertSame(0, $emptyIndicators['unknownAge']);

    $renderNarrative = static function (array $summary, array $indicators, string $language): string {
        $originalLanguage = Yii::$app->language;
        $formatter = Yii::$app->formatter;
        $originalLocale = $formatter->locale;
        try {
            Yii::$app->language = $language;
            $formatter->locale = $language;
            return Yii::$app->view->renderFile(Yii::getAlias('@frontend/views/site/_dashboard/_narrative.php'), [
                'narrative' => (new DemographicNarrativeService())->generate($summary, $indicators),
            ]);
        } finally {
            Yii::$app->language = $originalLanguage;
            $formatter->locale = $originalLocale;
        }
    };
    $emptyNarrative = $renderNarrative($empty, $emptyIndicators, 'id-ID');
    Assert::assertStringContainsString('Belum ada data penduduk atau keluarga saat ini.', $emptyNarrative);
    Assert::assertStringNotContainsString('Untuk setiap 100', $emptyNarrative);

    // Raw fixture rows deliberately cover boundary and legacy states without domain writes.
    $insert = static function (string $table, array $attributes) use ($db): int {
        $hex = bin2hex(random_bytes(16));
        $uuid = substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4)
            . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
        $db->createCommand()->insert('{{%' . $table . '}}', $attributes + [
            'uuid' => $uuid, 'created_at' => '2026-06-15 00:00:00',
        ])->execute();
        return (int) $db->getLastInsertID();
    };
    $resident = static fn (array $attributes) => $insert('resident', $attributes + [
        'resident_name' => 'Dashboard private test resident',
        'life_status' => LifeStatusHelper::ALIVE,
    ]);
    $male = $resident(['sex_code' => SexCodeHelper::MALE, 'birth_date' => '2011-06-15']);
    $female = $resident(['sex_code' => SexCodeHelper::FEMALE, 'birth_date' => '1961-06-15']);
    $unknown = $resident([]);
    $dead = $resident(['life_status' => LifeStatusHelper::DECEASED]);
    $deleted = $resident(['is_deleted' => 1, 'sex_code' => SexCodeHelper::MALE]);
    $family = $insert('family', []);
    $insert('family', []);
    $deletedFamily = $insert('family', ['is_deleted' => 1]);
    $member = static fn (int $familyId, int $residentId, array $attributes = []) =>
        $insert('family_member', $attributes + ['family_id' => $familyId, 'resident_id' => $residentId]);
    $member($family, $male);
    $member($family, $male);
    $member($family, $female, ['start_date' => '2026-06-15']);
    $member($family, $unknown, ['start_date' => '2026-06-16']);
    $member($family, $unknown, ['end_date' => '2026-06-15']);
    $member($family, $unknown, ['is_deleted' => 1]);
    $member($family, $dead);
    $member($family, $deleted);
    $member($deletedFamily, $unknown);

    $marriage = static fn (array $attributes) => $insert('marriage', $attributes + [
        'groom_name' => 'Dashboard private groom', 'bride_name' => 'Dashboard private bride',
    ]);
    $marriage(['marriage_date' => '2026-01-01', 'divorce_date' => '2026-06-15', 'groom_id' => $dead]);
    $marriage(['marriage_date' => '2025-12-31', 'divorce_date' => '2026-01-01']);
    $marriage(['marriage_date' => '2026-06-16', 'divorce_date' => '2026-06-17']);
    $marriage(['proposal_date' => '2026-06-15']);
    $marriage(['marriage_date' => '2026-06-15', 'is_deleted' => 1]);
    $insert('deceased', ['resident_id' => $dead, 'death_date' => '2026-06-15']);
    $insert('deceased', ['resident_id' => $deleted, 'death_date' => '2026-06-15', 'is_deleted' => 1]);

    $summary = $model->summary($date);
    Assert::assertSame([
        'population' => 3, 'families' => 2, 'male' => 1, 'female' => 1,
        'unknownSex' => 1, 'marriages' => 1, 'divorces' => 2, 'deaths' => 1,
        'averageFamilySize' => 1.0, 'asOf' => '2026-06-15', 'year' => 2026,
    ], $summary);
    $overview = $model->overviewData($date);
    Assert::assertSame($summary, $overview['summary']);
    $indicators = $overview['indicators'];
    Assert::assertSame(['0–14' => 0, '15–64' => 1, '65+' => 1], $indicators['ageGroups']);
    Assert::assertSame(2, $indicators['knownAge']);
    Assert::assertSame(1, $indicators['unknownAge']);
    Assert::assertSame(100.0, $indicators['sexRatio']);
    Assert::assertSame(50.0, $indicators['productiveAgeShare']);
    Assert::assertSame(100.0, $indicators['dependencyRatio']);
    Assert::assertSame(0.0, $indicators['childShare']);
    Assert::assertSame(50.0, $indicators['olderShare']);
    Assert::assertNull($indicators['agingIndex']);

    $beforeBirthday = $model->overviewData($date->modify('-1 day'))['indicators'];
    Assert::assertSame(['0–14' => 1, '15–64' => 1, '65+' => 0], $beforeBirthday['ageGroups']);
    Assert::assertSame(0.0, $beforeBirthday['agingIndex']);

    $indonesianNarrative = $renderNarrative($summary, $indicators, 'id-ID');
    Assert::assertStringContainsString('Desa ini memiliki 3 penduduk hidup dan 2 keluarga terdaftar', $indonesianNarrative);
    Assert::assertStringContainsString('rata-rata 1,0 anggota keluarga', $indonesianNarrative);
    Assert::assertStringContainsString('Dari penduduk yang diketahui usianya', $indonesianNarrative);
    Assert::assertStringContainsString('50,0', $indonesianNarrative);
    Assert::assertStringContainsString('terdapat sekitar 100,0 penduduk', $indonesianNarrative);
    Assert::assertStringContainsString('Usia tidak diketahui: 1', $indonesianNarrative);
    $englishNarrative = $renderNarrative($summary, $indicators, 'en-US');
    Assert::assertStringContainsString('The village has 3 living residents and 2 registered families', $englishNarrative);
    Assert::assertStringContainsString('an average of 1.0 current living members', $englishNarrative);
    Assert::assertStringContainsString('Of residents with known ages, 50.0', $englishNarrative);
    Assert::assertStringContainsString('approximately 100.0 residents', $englishNarrative);
    Assert::assertStringContainsString('Unknown age: 1', $englishNarrative);

    $partialSummary = array_replace($summary, ['families' => 0, 'averageFamilySize' => null]);
    $partialIndicators = array_replace($indicators, ['ageGroups' => ['0–14' => 0, '15–64' => 0, '65+' => 0], 'knownAge' => 0, 'productiveAgeShare' => null, 'dependencyRatio' => null, 'unknownAge' => 3]);
    $partialNarrative = $renderNarrative($partialSummary, $partialIndicators, 'id-ID');
    Assert::assertStringContainsString('Indikator usia belum dapat dihitung', $partialNarrative);
    Assert::assertStringNotContainsString('rata-rata', $partialNarrative);
    Assert::assertStringNotContainsString('Untuk setiap 100', $partialNarrative);
    $noProductiveAge = $renderNarrative($summary, array_replace($indicators, ['ageGroups' => ['0–14' => 1, '15–64' => 0, '65+' => 1], 'productiveAgeShare' => 0.0, 'dependencyRatio' => null]), 'en-US');
    Assert::assertStringContainsString('The dependency ratio is unavailable', $noProductiveAge);
    Assert::assertStringContainsString('0.0', $noProductiveAge);

    $I->amOnPage(Yii::$app->homeUrl);
    $I->seeResponseCodeIs(200);
    $I->see('3', '#dashboard-population .info-box-number');
    $I->seeElement('#dashboard-narrative');
    $I->see(Yii::t('frontend', 'Demographic overview'), '#dashboard-narrative-heading');
    Assert::assertStringNotContainsString('Dashboard private test resident', $I->grabPageSource());
    Assert::assertStringNotContainsString('Dashboard private groom', $I->grabPageSource());
    Assert::assertStringNotContainsString('Dashboard private bride', $I->grabPageSource());
} finally {
    $transaction->rollBack();
}
