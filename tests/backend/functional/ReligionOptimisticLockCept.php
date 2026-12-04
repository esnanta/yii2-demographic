<?php

use backend\models\search\ReligionSearch;
use common\models\Religion;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('reject stale religion updates and deletes using explicit expected versions');

$app = Yii::$app;
$originalCsrf = $app->request->enableCsrfValidation;
$enableCsrf = static function () use ($app): void {
    $app->request->enableCsrfValidation = true;
};
$app->on(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();

try {
    $migration->up();
    $record = new Religion(['title' => 'Religion optimistic locking pilot', 'description' => 'Original']);
    Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    $snapshot = static fn (): array => Religion::find()->withDeleted()->byId($record->id)->asArray()->one();
    $original = $snapshot();
    $update = Url::to(['/religion/update', 'id' => $record->id]);
    $delete = Url::to(['/religion/delete', 'id' => $record->id]);
    $view = Url::to(['/religion/view', 'id' => $record->id]);

    $identity = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $I->amOnPage(Url::to(['/religion/create']));
    $I->seeResponseCodeIs(200);
    $I->dontSeeElement('input[name="Religion[verlock]"]');

    $readForm = static function () use ($I, $app, $update): array {
        $I->amOnPage($update);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $version = $page->filter('input[type="hidden"][name="Religion[verlock]"]');
        Assert::assertCount(1, $version);
        $param = $app->request->csrfParam;
        $csrf = $page->filter('.religion-form form input[type="hidden"]')->reduce(
            static fn (Crawler $node): bool => $node->attr('name') === $param
        );
        Assert::assertCount(1, $csrf);
        Assert::assertNotEmpty($csrf->attr('value'));
        return [$version->attr('value'), $param => $csrf->attr('value')];
    };
    $a = $readForm();
    $b = $readForm();
    $version = array_shift($a);
    Assert::assertSame('0', $version);
    Assert::assertSame($version, array_shift($b));

    $post = static fn ($expected, string $description): array => [
        'Religion' => ['title' => $record->title, 'description' => $description, 'verlock' => $expected],
    ];
    $I->sendAjaxPostRequest($update, $post($version, 'Concurrent correction') + $b);
    $I->seeResponseCodeIs(302);
    $after = $snapshot();
    Assert::assertSame(1, (int) $after['verlock']);
    Assert::assertSame('Concurrent correction', $after['description']);
    Assert::assertSame((int) $identity->id, (int) $after['updated_by']);

    foreach ([$post($version, 'Stale edit'), $post($version, 'Concurrent correction')] as $payload) {
        $I->sendAjaxPostRequest($update, $payload + $a);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($after, $snapshot());
    }
    $missing = $post(1, 'Invalid edit');
    unset($missing['Religion']['verlock']);
    foreach ([$missing, $post(null, 'Invalid edit'), $post(-1, 'Invalid edit'),
        $post(['1'], 'Invalid edit'), $post('1.5', 'Invalid edit'), ['Religion' => 'invalid']] as $payload) {
        $I->sendAjaxPostRequest($update, $payload + $b);
        $I->seeResponseCodeIs(400);
        Assert::assertSame($after, $snapshot());
    }
    $I->sendAjaxPostRequest($update, $post(1, 'Invalid CSRF'));
    $I->seeResponseCodeIs(400);
    Assert::assertSame($after, $snapshot());

    $fresh = $readForm();
    Assert::assertSame('1', array_shift($fresh));
    $I->sendAjaxPostRequest($update, $post(1, 'Concurrent correction') + $fresh);
    $I->seeResponseCodeIs(302);
    Assert::assertSame($after, $snapshot());

    foreach ([[$view, '.religion-view'], [Url::to(['/religion/index', 'ReligionSearch' => ['title' => $record->title]]), '.religion-index']] as [$url, $selector]) {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $links = $page->filter($selector . ' a[data-method="post"][data-params]')->reduce(
            static fn (Crawler $node): bool => $node->attr('href') === $delete
        );
        Assert::assertCount(1, $links);
        Assert::assertSame(1, (int) json_decode($links->attr('data-params'), true)['verlock']);
    }
    $search = new ReligionSearch();
    $provider = $search->search(['ReligionSearch' => ['verlock' => 99]]);
    Assert::assertNotContains('verlock', $search->safeAttributes());
    Assert::assertArrayNotHasKey('verlock', $provider->sort->attributes);

    $I->sendAjaxPostRequest($delete, ['verlock' => 0] + $fresh);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($after, $snapshot());
    foreach ([[], ['verlock' => ['1']]] as $payload) {
        $I->sendAjaxPostRequest($delete, $payload + $fresh);
        $I->seeResponseCodeIs(400);
        Assert::assertSame($after, $snapshot());
    }
    $I->sendAjaxPostRequest($delete, ['verlock' => 1]);
    $I->seeResponseCodeIs(400);
    Assert::assertSame($after, $snapshot());

    $I->sendAjaxPostRequest($delete, ['verlock' => 1] + $fresh);
    $I->seeResponseCodeIs(302);
    $deleted = $snapshot();
    Assert::assertSame(1, (int) $deleted['is_deleted']);
    Assert::assertSame(2, (int) $deleted['verlock']);
    Assert::assertSame('Concurrent correction', $deleted['description']);
} finally {
    $app->off(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    $app->request->enableCsrfValidation = $originalCsrf;
    $migration->down();
}
