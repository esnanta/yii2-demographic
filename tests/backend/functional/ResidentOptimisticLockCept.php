<?php

use backend\models\search\ResidentSearch;
use common\helpers\LifeStatusHelper;
use common\models\Deceased;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('reject stale resident forms including changes from derived status synchronization');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();

try {
    $migration->up();
    $identity = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $resident = new Resident(['resident_name' => 'Resident version pilot', 'birth_date' => '1950-01-01', 'notes' => 'Original']);
    Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
    $snapshot = static fn (): array => Resident::find()->withDeleted()->byId($resident->id)->asArray()->one();
    $update = Url::to(['/resident/update', 'id' => $resident->id]);
    $delete = Url::to(['/resident/delete', 'id' => $resident->id]);
    $readVersion = static function () use ($I, $update): int {
        $I->amOnPage($update);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $input = $page->filter('input[type="hidden"][name="Resident[verlock]"]');
        Assert::assertCount(1, $input);
        return (int) $input->attr('value');
    };

    $I->amOnPage(Url::to(['/resident/create']));
    $I->seeResponseCodeIs(200);
    $I->dontSeeElement('input[name="Resident[verlock]"]');
    $expected = $readVersion();
    Assert::assertSame(0, $expected);
    $before = $snapshot();
    $I->sendAjaxPostRequest($update, ['Resident' => ['notes' => 'Missing version']]);
    $I->seeResponseCodeIs(400);
    Assert::assertSame($before, $snapshot());

    $death = new Deceased(['resident_id' => $resident->id, 'death_date' => '2020-01-01']);
    Assert::assertTrue($death->save(), json_encode($death->getErrors()));
    $afterDeath = $snapshot();
    Assert::assertSame($expected + 1, (int) $afterDeath['verlock']);
    Assert::assertSame(LifeStatusHelper::DECEASED, (int) $afterDeath['life_status']);
    $I->sendAjaxPostRequest($update, ['Resident' => ['verlock' => $expected, 'notes' => 'Stale correction']]);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($afterDeath, $snapshot());
    $I->sendAjaxPostRequest($delete, ['verlock' => $expected]);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($afterDeath, $snapshot());

    $fresh = $readVersion();
    Assert::assertSame($expected + 1, $fresh);
    $I->sendAjaxPostRequest($update, ['Resident' => [
        'verlock' => $fresh, 'notes' => 'Fresh correction',
        'life_status' => LifeStatusHelper::ALIVE, 'marital_status' => 1, 'is_deleted' => 1,
    ]]);
    $I->seeResponseCodeIs(302);
    $after = $snapshot();
    Assert::assertSame($fresh + 1, (int) $after['verlock']);
    Assert::assertSame('Fresh correction', $after['notes']);
    Assert::assertSame($afterDeath['life_status'], $after['life_status']);
    Assert::assertSame($afterDeath['marital_status'], $after['marital_status']);
    Assert::assertSame($afterDeath['is_deleted'], $after['is_deleted']);
    $I->sendAjaxPostRequest($update, ['Resident' => ['verlock' => $fresh + 1, 'birth_date' => '2021-01-01']]);
    $I->seeResponseCodeIs(200);
    Assert::assertSame($after, $snapshot());
    $I->sendAjaxPostRequest($delete, ['verlock' => $fresh + 1]);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($after, $snapshot());

    Assert::assertTrue($death->softDelete());
    $current = $snapshot();
    Assert::assertSame($fresh + 2, (int) $current['verlock']);
    Assert::assertSame(LifeStatusHelper::ALIVE, (int) $current['life_status']);
    foreach ([
        [Url::to(['/resident/view', 'id' => $resident->id]), '.resident-view'],
        [Url::to(['/resident/index', 'ResidentSearch' => ['resident_name' => $resident->resident_name]]), '.resident-index'],
    ] as [$url, $selector]) {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $links = $page->filter($selector . ' a[data-method="post"][data-params]')->reduce(
            static fn (Crawler $node): bool => $node->attr('href') === $delete
        );
        Assert::assertCount(1, $links);
        Assert::assertSame((int) $current['verlock'], (int) json_decode($links->attr('data-params'), true)['verlock']);
    }
    $search = new ResidentSearch();
    $provider = $search->search(['ResidentSearch' => ['verlock' => 99]]);
    Assert::assertNotContains('verlock', $search->safeAttributes());
    Assert::assertArrayNotHasKey('verlock', $provider->sort->attributes);
    Assert::assertContains('life_status', $search->safeAttributes());
    Assert::assertContains('marital_status', $search->safeAttributes());
    $I->sendAjaxPostRequest($delete, ['verlock' => (int) $current['verlock']]);
    $I->seeResponseCodeIs(302);
    $deleted = $snapshot();
    Assert::assertSame(1, (int) $deleted['is_deleted']);
    Assert::assertSame((int) $current['verlock'] + 1, (int) $deleted['verlock']);
} finally {
    $migration->down();
}
