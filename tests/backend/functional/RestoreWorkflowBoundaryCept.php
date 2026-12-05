<?php

use common\models\Religion;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('reject unauthorized and malformed restore requests across all demographic modules');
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
    $religion = new Religion(['title' => 'Restore boundary religion']);
    $resident = new Resident(['resident_name' => 'Restore boundary resident']);
    Assert::assertTrue($religion->save());
    Assert::assertTrue($resident->save());
    Assert::assertTrue($religion->softDelete());
    Assert::assertTrue($resident->softDelete());
    $modules = [
        'religion' => 'Religion', 'education' => 'Education', 'occupation' => 'Occupation',
        'nationality' => 'Nationality', 'income' => 'Income', 'disability' => 'Disability',
        'province' => 'Province', 'regency' => 'Regency', 'district' => 'District', 'village' => 'Village',
        'resident' => 'Resident', 'resident-disability' => 'ResidentDisability', 'family' => 'Family',
        'family-member' => 'FamilyMember', 'marriage' => 'Marriage', 'deceased' => 'Deceased',
    ];
    $snapshot = static function () use ($modules): array {
        $rows = [];
        foreach ($modules as $name) {
            $class = 'common\\models\\' . $name;
            $rows[$name] = $class::find()->withDeleted()->orderBy('id')->asArray()->all();
        }
        return $rows;
    };
    $before = $snapshot();
    $missing = [];
    foreach ($modules as $route => $name) {
        $class = 'common\\models\\' . $name;
        $missing[$route] = (int) $class::find()->withDeleted()->max('id') + 1;
    }
    // The application login guard runs before protected controller actions.
    foreach ($modules as $route => $name) {
        $I->amOnPage(Url::to(['/' . $route . '/index', 'visibility' => 'deleted']));
        $I->seeElement('input[name="LoginForm[username]"]');
        $I->sendAjaxPostRequest(Url::to(['/' . $route . '/restore', 'id' => $missing[$route]]), ['verlock' => 0]);
        $I->seeResponseCodeIs(302);
        Assert::assertSame(Url::to(['/sign-in/login'], true), $app->response->headers->get('X-Redirect'));
        Assert::assertSame($before, $snapshot());
    }
    $manager = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($manager);
    $I->amLoggedInAs($manager);
    $I->amOnPage(Url::to(['/religion/create']));
    $I->seeResponseCodeIs(200);
    $page = new Crawler($I->grabPageSource());
    $csrf = $page->filter('.religion-form form input[type="hidden"]')->reduce(
        static fn (Crawler $node): bool => $node->attr('name') === $app->request->csrfParam
    );
    Assert::assertCount(1, $csrf);
    Assert::assertNotEmpty($csrf->attr('value'));
    $token = [$app->request->csrfParam => $csrf->attr('value')];
    $auth = $app->authManager;
    $role = $auth->getRole(User::ROLE_MANAGER);
    $userRole = $auth->getRole(User::ROLE_USER);
    // CRUD grants are inherited from User as well as granted directly to Manager.
    $withoutPermission = static function (string $name, callable $check) use ($auth, $role, $userRole, $app, $manager): void {
        $permission = $auth->getPermission($name);
        Assert::assertNotNull($permission);
        $removed = [];
        try {
            foreach ([$role, $userRole] as $source) {
                if ($auth->hasChild($source, $permission)) {
                    Assert::assertTrue($auth->removeChild($source, $permission));
                    $removed[] = $source;
                }
            }
            Assert::assertNotEmpty($removed);
            $auth->invalidateCache();
            $app->user->setIdentity($manager);
            Assert::assertFalse($app->user->can($name, [], false), $name);
            $check();
        } finally {
            foreach ($removed as $source) {
                Assert::assertTrue($auth->addChild($source, $permission));
            }
            $auth->invalidateCache();
            $app->user->setIdentity($manager);
        }
        Assert::assertTrue($app->user->can($name, [], false), $name);
    };
    foreach ($modules as $route => $name) {
        $I->comment('Restore boundary: ' . $route);
        $url = Url::to(['/' . $route . '/restore', 'id' => $missing[$route]]);
        foreach (['HEAD', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $I->sendAjaxRequest($method, $url, ['verlock' => 0] + $token);
            $I->seeResponseCodeIs(405);
            Assert::assertSame($before, $snapshot());
        }
        $I->sendAjaxPostRequest($url, ['verlock' => 0, $app->request->csrfParam => 'invalid-csrf-token']);
        $I->seeResponseCodeIs(400);
        $I->sendAjaxPostRequest($url, ['verlock' => 0] + $token);
        $I->seeResponseCodeIs(404);
        foreach (['index', 'view'] as $action) {
            $args = ['/' . $route . '/' . $action, 'visibility' => ['deleted']];
            if ($action === 'view') {
                $args['id'] = $missing[$route];
            }
            $I->amOnPage(Url::to($args));
            $I->seeResponseCodeIs(400);
        }
        $I->amOnPage(Url::to(['/' . $route . '/view', 'id' => $missing[$route], 'visibility' => 'all']));
        $I->seeResponseCodeIs(400);
        Assert::assertSame($before, $snapshot());
        $module = lcfirst($name);
        $withoutPermission($module . '.index', static function () use ($I, $route, $app, $module, $before, $snapshot): void {
            Assert::assertTrue($app->user->can($module . '.viewDeleted', [], false));
            $I->amOnPage(Url::to(['/' . $route . '/index', 'visibility' => 'deleted']));
            $I->seeResponseCodeIs(403);
            Assert::assertSame($before, $snapshot());
        });
    }
    foreach ([[$religion, 'religion'], [$resident, 'resident']] as [$record, $route]) {
        $url = Url::to(['/' . $route . '/restore', 'id' => $record->id]);
        foreach (['', 'invalid', '1.5', '2147483648'] as $version) {
            $I->sendAjaxPostRequest($url, ['verlock' => $version] + $token);
            $I->seeResponseCodeIs(400);
            Assert::assertSame($before, $snapshot());
        }
        $withoutPermission($route . '.view', static function () use ($I, $route, $record, $app, $before, $snapshot): void {
            Assert::assertTrue($app->user->can($route . '.viewDeleted', [], false));
            $I->amOnPage(Url::to(['/' . $route . '/view', 'id' => $record->id, 'visibility' => 'deleted']));
            $I->seeResponseCodeIs(403);
            Assert::assertSame($before, $snapshot());
        });
    }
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
