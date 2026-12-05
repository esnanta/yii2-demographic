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
$I->wantTo('enforce authorized religion deleted visibility and versioned restoration');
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
    $auth = $app->authManager;
    $modules = ['religion', 'education', 'occupation', 'nationality', 'income', 'disability',
        'province', 'regency', 'district', 'village', 'resident', 'family', 'familyMember',
        'residentDisability', 'marriage', 'deceased'];
    foreach ($modules as $module) {
        foreach (['viewDeleted', 'restore'] as $action) {
            $permission = $auth->getPermission($module . '.' . $action);
            Assert::assertNotNull($permission);
            Assert::assertTrue($auth->hasChild($auth->getRole(User::ROLE_ADMINISTRATOR), $permission));
            Assert::assertTrue($auth->hasChild($auth->getRole(User::ROLE_MANAGER), $permission));
            Assert::assertFalse($auth->hasChild($auth->getRole(User::ROLE_USER), $permission));
        }
    }

    $record = new Religion(['title' => 'Religion restore pilot deleted', 'description' => 'Original']);
    $active = new Religion(['title' => 'Religion restore pilot active']);
    Assert::assertTrue($record->save());
    Assert::assertTrue($active->save());
    Assert::assertTrue($record->softDelete());
    $snapshot = static fn (): array => Religion::find()->withDeleted()->andWhere(['id' => [$record->id, $active->id]])
        ->orderBy('id')->asArray()->all();
    $before = $snapshot();
    $index = static fn ($visibility) => Url::to(['/religion/index', 'visibility' => $visibility,
        'ReligionSearch' => ['title' => 'Religion restore pilot']]);
    $view = Url::to(['/religion/view', 'id' => $record->id, 'visibility' => 'deleted']);
    $ordinaryView = Url::to(['/religion/view', 'id' => $record->id]);
    $update = Url::to(['/religion/update', 'id' => $record->id]);
    $delete = Url::to(['/religion/delete', 'id' => $record->id]);
    $url = Url::to(['/religion/restore', 'id' => $record->id]);

    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $I->amOnPage($index('active'));
    $I->seeResponseCodeIs(200);
    $I->see($active->title, '.religion-index');
    $I->dontSee($record->title, '.religion-index');
    foreach ([$index('deleted'), $index('all'), $view] as $route) {
        $I->amOnPage($route);
        $I->seeResponseCodeIs(403);
    }
    $I->amOnPage($ordinaryView);
    $I->seeResponseCodeIs(404);
    Assert::assertSame($before, $snapshot());

    $manager = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($manager);
    $I->amLoggedInAs($manager);
    foreach (['active', 'deleted', 'all'] as $scope) {
        $I->amOnPage($index($scope));
        $I->seeResponseCodeIs(200);
        if ($scope === 'active') {
            $I->dontSee($record->title, '.religion-index');
        } else {
            $I->see($record->title, '.religion-index');
        }
        if ($scope === 'deleted') {
            $I->dontSee($active->title, '.religion-index');
        } else {
            $I->see($active->title, '.religion-index');
        }
    }
    $I->amOnPage($index('invalid'));
    $I->seeResponseCodeIs(400);
    $I->amOnPage(Url::to(['/religion/create']));
    $I->seeResponseCodeIs(200);
    $page = new Crawler($I->grabPageSource());
    $csrf = $page->filter('.religion-form form input[type="hidden"]')->reduce(
        static fn (Crawler $node): bool => $node->attr('name') === $app->request->csrfParam
    );
    Assert::assertCount(1, $csrf);
    $token = [$app->request->csrfParam => $csrf->attr('value')];
    foreach ([$index('deleted'), $view] as $route) {
        $I->amOnPage($route);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $links = $page->filter('a[data-method="post"][data-params]')->reduce(
            static fn (Crawler $node): bool => $node->attr('href') === $url
        );
        Assert::assertCount(1, $links);
        Assert::assertSame((int) $record->verlock, (int) json_decode($links->attr('data-params'), true)['verlock']);
        foreach ([$update, $delete] as $hidden) {
            Assert::assertCount(0, $page->filter('a')->reduce(
                static fn (Crawler $node): bool => $node->attr('href') === $hidden
            ));
        }
    }
    $I->amOnPage($url);
    $I->seeResponseCodeIs(405);
    $I->amOnPage($update);
    $I->seeResponseCodeIs(404);
    $I->sendAjaxPostRequest($delete, ['verlock' => $record->verlock] + $token);
    $I->seeResponseCodeIs(404);
    $I->sendAjaxPostRequest($url, ['verlock' => $record->verlock]);
    $I->seeResponseCodeIs(400);
    foreach ([[], ['verlock' => ['1']], ['verlock' => -1]] as $payload) {
        $I->sendAjaxPostRequest($url, $payload + $token);
        $I->seeResponseCodeIs(400);
    }
    $I->sendAjaxPostRequest($url, ['verlock' => (int) $record->verlock + 1] + $token);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($before, $snapshot());

    $role = $auth->getRole(User::ROLE_MANAGER);
    foreach (['religion.viewDeleted', 'religion.restore'] as $name) {
        $permission = $auth->getPermission($name);
        Assert::assertTrue($auth->removeChild($role, $permission));
        try {
            $auth->invalidateCache();
            $app->user->setIdentity($manager);
            Assert::assertFalse($app->user->can($name));
            $I->sendAjaxPostRequest($url, ['verlock' => $record->verlock] + $token);
            $I->seeResponseCodeIs(403);
            Assert::assertSame($before, $snapshot());
        } finally {
            Assert::assertTrue($auth->addChild($role, $permission));
            $auth->invalidateCache();
            $app->user->setIdentity($manager);
        }
    }
    $I->sendAjaxPostRequest($url, ['verlock' => $record->verlock,
        'Religion' => ['title' => 'Forged title']] + $token);
    $I->seeResponseCodeIs(302);
    $after = Religion::findOne($record->id);
    Assert::assertNotNull($after);
    Assert::assertSame($record->title, $after->title);
    Assert::assertSame($record->uuid, $after->uuid);
    Assert::assertSame($record->description, $after->description);
    Assert::assertSame((int) $record->verlock + 1, (int) $after->verlock);
    Assert::assertNull($after->deleted_at);
    Assert::assertNull($after->deleted_by);
    Assert::assertSame((int) $manager->id, (int) $after->updated_by);
    $I->sendAjaxPostRequest($url, ['verlock' => $after->verlock] + $token);
    $I->seeResponseCodeIs(404);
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
