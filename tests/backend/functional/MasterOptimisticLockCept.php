<?php

use common\models\Disability;
use common\models\District;
use common\models\Education;
use common\models\Income;
use common\models\Nationality;
use common\models\Occupation;
use common\models\Province;
use common\models\Regency;
use common\models\User;
use common\models\Village;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('enforce versioned CRUD across the remaining demographic master modules');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();

try {
    $migration->up();
    $identity = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);

    $records = [];
    foreach ([Education::class, Occupation::class, Nationality::class, Disability::class, Province::class] as $class) {
        $name = (new ReflectionClass($class))->getShortName();
        $record = new $class(['title' => 'Versioned master ' . $name, 'description' => 'Original']);
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
        $records[] = $record;
    }
    $province = $records[4];
    $regency = new Regency(['title' => 'Versioned master Regency', 'description' => 'Original', 'province_id' => $province->id]);
    Assert::assertTrue($regency->save(), json_encode($regency->getErrors()));
    $district = new District(['title' => 'Versioned master District', 'description' => 'Original', 'regency_id' => $regency->id]);
    Assert::assertTrue($district->save(), json_encode($district->getErrors()));
    $village = new Village(['title' => 'Versioned master Village', 'description' => 'Original', 'district_id' => $district->id]);
    Assert::assertTrue($village->save(), json_encode($village->getErrors()));
    // Seed an isolated income fixture without changing or depending on existing ranges.
    // Validation is deliberately retained for all HTTP updates below.
    $income = new Income(['title' => 'Versioned master Income', 'description' => 'Original',
        'min_amount' => 0, 'max_amount' => 0]);
    $existing = Income::find()->all();
    // The seeded income ranges may cover every nonnegative value. Temporarily soft-delete
    // them within the functional test transaction using fixture-only writes.
    foreach ($existing as $row) {
        Income::updateAll(['is_deleted' => 1], ['id' => $row->id]);
    }
    Assert::assertTrue($income->save(), json_encode($income->getErrors()));
    $records = array_merge($records, [$regency, $district, $village, $income]);

    // Delete children before their parents to preserve reference protection.
    foreach (array_reverse($records) as $record) {
        $class = get_class($record);
        $name = $record->formName();
        $module = strtolower($name);
        $I->comment('Versioned CRUD: ' . $name);
        $snapshot = static fn (): array => $class::find()->withDeleted()->byId($record->id)->asArray()->one();
        $before = $snapshot();
        $update = Url::to(['/' . $module . '/update', 'id' => $record->id]);
        $delete = Url::to(['/' . $module . '/delete', 'id' => $record->id]);
        $I->amOnPage($update);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $input = $page->filter('input[type="hidden"][name="' . $name . '[verlock]"]');
        Assert::assertCount(1, $input);
        Assert::assertSame('0', $input->attr('value'));
        $payload = $record->getAttributes($record->safeAttributes());
        $payload['description'] = 'Updated master description';
        $I->sendAjaxPostRequest($update, [$name => $payload]);
        $I->seeResponseCodeIs(400);
        Assert::assertSame($before, $snapshot());
        $payload['verlock'] = 0;
        $I->sendAjaxPostRequest($update, [$name => $payload]);
        $I->seeResponseCodeIs(302);
        $after = $snapshot();
        Assert::assertSame(1, (int) $after['verlock']);
        Assert::assertSame('Updated master description', $after['description']);
        $I->sendAjaxPostRequest($update, [$name => $payload]);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($after, $snapshot());

        $searchClass = 'backend\\models\\search\\' . $name . 'Search';
        $search = new $searchClass();
        $provider = $search->search([$search->formName() => ['verlock' => 99]]);
        Assert::assertNotContains('verlock', $search->safeAttributes());
        Assert::assertArrayNotHasKey('verlock', $provider->sort->attributes);

        foreach ([
            [Url::to(['/' . $module . '/view', 'id' => $record->id]), '.' . $module . '-view'],
            [Url::to(['/' . $module . '/index', $search->formName() => ['title' => $record->title]]), '.' . $module . '-index'],
        ] as [$url, $selector]) {
            $I->amOnPage($url);
            $I->seeResponseCodeIs(200);
            $page = new Crawler($I->grabPageSource());
            $links = $page->filter($selector . ' a[data-method="post"][data-params]')->reduce(
                static fn (Crawler $node): bool => $node->attr('href') === $delete
            );
            Assert::assertCount(1, $links);
            Assert::assertSame(1, (int) json_decode($links->attr('data-params'), true)['verlock']);
        }
        $I->sendAjaxPostRequest($delete, ['verlock' => 0]);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($after, $snapshot());
        $I->sendAjaxPostRequest($delete, ['verlock' => 1]);
        $I->seeResponseCodeIs(302);
        $deleted = $snapshot();
        Assert::assertSame(1, (int) $deleted['is_deleted']);
        Assert::assertSame(2, (int) $deleted['verlock']);
    }
} finally {
    // Restore fixture-only income changes explicitly as well as suite isolation.
    foreach ($existing ?? [] as $row) {
        Income::updateAll(['is_deleted' => $row->is_deleted], ['id' => $row->id]);
    }
    $migration->down();
}
