<?php

use common\models\Religion;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('display exactly one success notification after each successful CRUD mutation');

$app = Yii::$app;
$originalCsrf = $app->request->enableCsrfValidation;
$enableCsrf = static function () use ($app): void {
    $app->request->enableCsrfValidation = true;
};
$app->on(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
require_once Yii::getAlias('@common/migrations/project/rbac/m261205_120000_add_demographic_restore_permissions.php');
$crud = new m261201_110000_init_demographic_permissions();
$restore = new m261205_120000_add_demographic_restore_permissions();
$crudApplied = $restoreApplied = false;

try {
    $crud->up();
    $crudApplied = true;
    $restore->up();
    $restoreApplied = true;
    $manager = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($manager);
    $I->amLoggedInAs($manager);
    $create = Url::to(['/religion/create']);
    $title = 'CRUD notification ' . bin2hex(random_bytes(8));
    $selector = '.content .alert-success';
    $none = static function () use ($I, $selector): void {
        $I->dontSeeElement($selector);
    };
    $success = static function (string $message, string $destination) use ($I, $selector, $none): void {
        $I->amOnPage($destination);
        $I->seeResponseCodeIs(200);
        $I->see(Yii::t('backend', $message), $selector);
        Assert::assertCount(1, (new Crawler($I->grabPageSource()))->filter($selector));
        $I->amOnPage($destination);
        $none();
    };

    $I->amOnPage($create);
    $I->seeResponseCodeIs(200);
    $none();
    $page = new Crawler($I->grabPageSource());
    $csrf = $page->filter('.religion-form form input[type="hidden"]')->reduce(
        static fn (Crawler $node): bool => $node->attr('name') === $app->request->csrfParam
    );
    Assert::assertCount(1, $csrf);
    $token = [$app->request->csrfParam => $csrf->attr('value')];
    $I->sendAjaxPostRequest($create, ['Religion' => ['title' => '']] + $token);
    $I->seeResponseCodeIs(200);
    $none();
    $I->sendAjaxPostRequest($create, ['Religion' => ['title' => $title]]);
    $I->seeResponseCodeIs(400);
    Assert::assertNull(Religion::findOne(['title' => $title]));
    $I->amOnPage($create);
    $none();

    $I->sendAjaxPostRequest($create, ['Religion' => ['title' => $title]] + $token);
    $I->seeResponseCodeIs(302);
    $record = Religion::findOne(['title' => $title]);
    Assert::assertNotNull($record);
    $id = $record->id;
    $view = Url::to(['/religion/view', 'id' => $id]);
    $update = Url::to(['/religion/update', 'id' => $id]);
    $delete = Url::to(['/religion/delete', 'id' => $id]);
    $restoreUrl = Url::to(['/religion/restore', 'id' => $id]);
    $index = Url::to(['/religion/index']);
    $deletedIndex = Url::to(['/religion/index', 'visibility' => 'deleted']);
    $snapshot = static fn (): array => Religion::find()->withDeleted()->byId($id)->asArray()->one();
    $success('Data saved successfully.', $view);

    $before = $snapshot();
    $version = (int) $before['verlock'];
    $I->amOnPage($update);
    $none();
    $I->sendAjaxPostRequest($update, ['Religion' => ['title' => '', 'verlock' => $version]] + $token);
    $I->seeResponseCodeIs(200);
    $none();
    Assert::assertSame($before, $snapshot());
    $I->sendAjaxPostRequest($update, ['Religion' => ['title' => $title, 'description' => 'Updated', 'verlock' => $version]] + $token);
    $I->seeResponseCodeIs(302);
    $after = $snapshot();
    Assert::assertSame('Updated', $after['description']);
    Assert::assertSame($version + 1, (int) $after['verlock']);
    $success('Data updated successfully.', $view);

    $I->sendAjaxPostRequest($update, ['Religion' => ['title' => $title, 'verlock' => $version]] + $token);
    $I->seeResponseCodeIs(409);
    $I->amOnPage($view);
    $none();
    Assert::assertSame($after, $snapshot());
    $I->sendAjaxPostRequest($delete, ['verlock' => $version] + $token);
    $I->seeResponseCodeIs(409);
    $I->amOnPage($view);
    $none();
    Assert::assertSame($after, $snapshot());

    $I->sendAjaxPostRequest($delete, ['verlock' => $after['verlock']] + $token);
    $I->seeResponseCodeIs(302);
    $deleted = $snapshot();
    Assert::assertSame(1, (int) $deleted['is_deleted']);
    $success('Data deleted successfully.', $index);

    $I->sendAjaxPostRequest($restoreUrl, ['verlock' => $after['verlock']] + $token);
    $I->seeResponseCodeIs(409);
    $I->amOnPage($deletedIndex);
    $none();
    Assert::assertSame($deleted, $snapshot());

    $I->sendAjaxPostRequest($restoreUrl, ['verlock' => $deleted['verlock']] + $token);
    $I->seeResponseCodeIs(302);
    Assert::assertSame(0, (int) $snapshot()['is_deleted']);
    $success('Data restored successfully.', $deletedIndex);

    $user = User::findOne(['username' => 'user']);
    Assert::assertNotNull($user);
    $I->amLoggedInAs($user);
    $I->amOnPage($create);
    $I->seeResponseCodeIs(403);
    $I->amOnPage($index);
    $none();
} finally {
    $app->off(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    $app->request->enableCsrfValidation = $originalCsrf;
    if ($restoreApplied) {
        $restore->down();
    }
    if ($crudApplied) {
        $crud->down();
    }
}
