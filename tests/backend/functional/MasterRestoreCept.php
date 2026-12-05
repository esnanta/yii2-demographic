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
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('enforce authorized master restoration and preserve geographic and income integrity');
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
$existing = [];
try {
    $crud->up();
    $crudApplied = true;
    $restore->up();
    $restoreApplied = true;
    $records = [];
    foreach ([Education::class, Occupation::class, Nationality::class, Disability::class, Province::class] as $class) {
        $name = (new ReflectionClass($class))->getShortName();
        $record = new $class(['title' => 'Restore master ' . $name, 'description' => 'Original']);
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
        $records[] = $record;
    }
    $province = $records[4];
    $regency = new Regency(['title' => 'Restore master Regency', 'province_id' => $province->id]);
    Assert::assertTrue($regency->save(), json_encode($regency->getErrors()));
    $district = new District(['title' => 'Restore master District', 'regency_id' => $regency->id]);
    Assert::assertTrue($district->save(), json_encode($district->getErrors()));
    $village = new Village(['title' => 'Restore master Village', 'district_id' => $district->id]);
    Assert::assertTrue($village->save(), json_encode($village->getErrors()));
    // Isolate income fixtures within the functional suite transaction.
    $existing = Income::find()->all();
    foreach ($existing as $row) {
        Income::updateAll(['is_deleted' => 1], ['id' => $row->id]);
    }
    $income = new Income(['title' => 'Restore master Income', 'min_amount' => 100, 'max_amount' => 200]);
    Assert::assertTrue($income->save(), json_encode($income->getErrors()));
    $records = array_merge($records, [$regency, $district, $village, $income]);
    foreach (array_reverse($records) as $record) {
        Assert::assertTrue($record->softDelete(), json_encode($record->getErrors()));
    }
    $conflict = new Income(['title' => 'Restore conflict Income', 'min_amount' => 200, 'max_amount' => 300]);
    Assert::assertTrue($conflict->save(), json_encode($conflict->getErrors()));
    $snapshot = static fn (): array => array_map(static fn ($record) =>
        $record::find()->withDeleted()->byId($record->id)->asArray()->one(), array_merge($records, [$conflict]));
    $original = $snapshot();

    $user = User::findOne(['username' => 'user']);
    $manager = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($user);
    Assert::assertNotNull($manager);
    $I->amLoggedInAs($user);
    foreach ($records as $record) {
        $module = strtolower($record->formName());
        $index = static fn ($scope) => Url::to(['/' . $module . '/index', 'visibility' => $scope,
            $record->formName() . 'Search' => ['title' => $record->title]]);
        $I->amOnPage($index('active'));
        $I->seeResponseCodeIs(200);
        $I->dontSee($record->title, '.' . $module . '-index');
        foreach ([$index('deleted'), $index('all'),
            Url::to(['/' . $module . '/view', 'id' => $record->id, 'visibility' => 'deleted'])] as $url) {
            $I->amOnPage($url);
            $I->seeResponseCodeIs(403);
        }
    }
    Assert::assertSame($original, $snapshot());

    $I->amLoggedInAs($manager);
    $I->amOnPage(Url::to(['/education/create']));
    $I->seeResponseCodeIs(200);
    $page = new Crawler($I->grabPageSource());
    $csrf = $page->filter('.education-form form input[type="hidden"]')->reduce(
        static fn (Crawler $node): bool => $node->attr('name') === $app->request->csrfParam
    );
    Assert::assertCount(1, $csrf);
    Assert::assertNotEmpty($csrf->attr('value'));
    $token = [$app->request->csrfParam => $csrf->attr('value')];

    // Each child must fail while its persisted parent is deleted.
    foreach ([$regency, $district, $village, $income] as $record) {
        $module = strtolower($record->formName());
        $I->sendAjaxPostRequest(Url::to(['/' . $module . '/restore', 'id' => $record->id]),
            ['verlock' => $record->verlock] + $token);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($original, $snapshot());
    }
    Assert::assertTrue($conflict->softDelete());

    // Restore geographic parents before children. Exercise every module through HTTP.
    foreach ($records as $record) {
        $class = get_class($record);
        $module = strtolower($record->formName());
        $name = $record->formName();
        $I->comment('Restore master: ' . $name);
        $index = static fn ($scope) => Url::to(['/' . $module . '/index', 'visibility' => $scope,
            $name . 'Search' => ['title' => $record->title]]);
        $view = Url::to(['/' . $module . '/view', 'id' => $record->id, 'visibility' => 'deleted']);
        $activeView = Url::to(['/' . $module . '/view', 'id' => $record->id]);
        $url = Url::to(['/' . $module . '/restore', 'id' => $record->id]);
        $update = Url::to(['/' . $module . '/update', 'id' => $record->id]);
        $delete = Url::to(['/' . $module . '/delete', 'id' => $record->id]);
        $before = $snapshot();
        $previous = $class::find()->deleted()->byId($record->id)->asArray()->one();
        Assert::assertNotNull($previous);
        foreach (['active', 'deleted', 'all'] as $scope) {
            $I->amOnPage($index($scope));
            $I->seeResponseCodeIs(200);
            if ($scope === 'active') {
                $I->dontSee($record->title, '.' . $module . '-index');
            } else {
                $I->see($record->title, '.' . $module . '-index');
            }
        }
        foreach ([$index('deleted'), $view] as $route) {
            $I->amOnPage($route);
            $I->seeResponseCodeIs(200);
            $page = new Crawler($I->grabPageSource());
            $links = $page->filter('a[data-method="post"][data-params]')->reduce(
                static fn (Crawler $node): bool => $node->attr('href') === $url
            );
            Assert::assertCount(1, $links);
            Assert::assertSame((int) $previous['verlock'], (int) json_decode($links->attr('data-params'), true)['verlock']);
            foreach ([$update, $delete] as $hidden) {
                Assert::assertCount(0, $page->filter('a')->reduce(
                    static fn (Crawler $node): bool => $node->attr('href') === $hidden
                ));
            }
        }
        $I->amOnPage($index('invalid'));
        $I->seeResponseCodeIs(400);
        $I->amOnPage($activeView);
        $I->seeResponseCodeIs(404);
        $I->amOnPage($update);
        $I->seeResponseCodeIs(404);
        $I->amOnPage($url);
        $I->seeResponseCodeIs(405);
        $I->sendAjaxPostRequest($delete, ['verlock' => $previous['verlock']] + $token);
        $I->seeResponseCodeIs(404);
        $I->sendAjaxPostRequest($url, ['verlock' => $previous['verlock']]);
        $I->seeResponseCodeIs(400);
        foreach ([[], ['verlock' => ['1']], ['verlock' => -1]] as $payload) {
            $I->sendAjaxPostRequest($url, $payload + $token);
            $I->seeResponseCodeIs(400);
        }
        $I->sendAjaxPostRequest($url, ['verlock' => (int) $previous['verlock'] + 1] + $token);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($before, $snapshot());

        $auth = $app->authManager;
        $role = $auth->getRole(User::ROLE_MANAGER);
        foreach (['viewDeleted', 'restore'] as $action) {
            $permission = $auth->getPermission($module . '.' . $action);
            Assert::assertTrue($auth->removeChild($role, $permission));
            try {
                $auth->invalidateCache();
                $app->user->setIdentity($manager);
                Assert::assertFalse($app->user->can($module . '.' . $action));
                $I->sendAjaxPostRequest($url, ['verlock' => $previous['verlock']] + $token);
                $I->seeResponseCodeIs(403);
                Assert::assertSame($before, $snapshot());
            } finally {
                Assert::assertTrue($auth->addChild($role, $permission));
                $auth->invalidateCache();
                $app->user->setIdentity($manager);
            }
        }
        $I->sendAjaxPostRequest($url, ['verlock' => $previous['verlock'],
            $name => ['title' => 'Forged title', 'min_amount' => 0, 'province_id' => 0]] + $token);
        $I->seeResponseCodeIs(302);
        $after = $class::findOne($record->id);
        Assert::assertNotNull($after);
        foreach ($previous as $field => $value) {
            if (!in_array($field, ['is_deleted', 'deleted_at', 'deleted_by', 'updated_at', 'updated_by', 'verlock'], true)) {
                Assert::assertSame($value, $after->$field);
            }
        }
        Assert::assertSame((int) $previous['verlock'] + 1, (int) $after->verlock);
        Assert::assertSame(0, (int) $after->is_deleted);
        Assert::assertNull($after->deleted_at);
        Assert::assertNull($after->deleted_by);
        Assert::assertSame((int) $manager->id, (int) $after->updated_by);
        $expected = $before;
        $position = array_search($record, $records, true);
        $expected[$position] = $after->getAttributes();
        Assert::assertSame($expected, $snapshot());
        $I->sendAjaxPostRequest($url, ['verlock' => $after->verlock] + $token);
        $I->seeResponseCodeIs(404);
        $I->amOnPage($index('active'));
        $I->seeResponseCodeIs(200);
        $I->see($record->title, '.' . $module . '-index');
    }
} finally {
    foreach ($existing as $row) {
        Income::updateAll(['is_deleted' => $row->is_deleted], ['id' => $row->id]);
    }
    $app->off(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    $app->request->enableCsrfValidation = $originalCsrf;
    if ($restoreApplied) {
        $restore->down();
    }
    if ($crudApplied) {
        $crud->down();
    }
}
