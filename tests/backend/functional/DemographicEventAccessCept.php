<?php

use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('restrict demographic event routes and sidebar links by permission');

require_once Yii::getAlias('@common/migrations/project/rbac/m261219_130000_add_demographic_event_permissions.php');
$migration = new m261219_130000_add_demographic_event_permissions();
$migration->up();
$modules = [
    ['residentMoveIn', 'resident-move-in', 'Resident Move In'],
    ['residentMoveOut', 'resident-move-out', 'Resident Move Out'],
    ['birth', 'birth', 'Births'],
];
$auth = Yii::$app->authManager;

try {
    foreach ([User::ROLE_ADMINISTRATOR, User::ROLE_MANAGER, User::ROLE_USER] as $roleName) {
        $role = $auth->getRole($roleName);
        Assert::assertNotNull($role);
        foreach ($modules as [$permission]) {
            foreach (['index', 'view', 'create', 'update'] as $action) {
                $item = $auth->getPermission($permission . '.' . $action);
                Assert::assertNotNull($item);
                Assert::assertTrue($auth->hasChild($role, $item));
            }
            Assert::assertNull($auth->getPermission($permission . '.delete'));
        }
    }

    foreach ($modules as [, $route]) {
        $I->amOnPage(Url::to(['/' . $route . '/index']));
        $I->seeElement('input[name="LoginForm[username]"]');
    }

    foreach (['user', 'manager', 'webmaster'] as $username) {
        $identity = User::findOne(['username' => $username]);
        Assert::assertNotNull($identity);
        $I->amLoggedInAs($identity);
        foreach ($modules as [, $route, $label]) {
            $url = Url::to(['/' . $route . '/index']);
            $I->amOnPage($url);
            $I->seeResponseCodeIs(200);
            $I->seeElement('aside.main-sidebar a[href="' . $url . '"]');
            $I->see(Yii::t('backend', $label), 'aside.main-sidebar');
            $I->amOnPage(Url::to(['/' . $route . '/create']));
            $I->seeResponseCodeIs(200);
        }
    }

    $identity = User::findOne(['username' => 'user']);
    $I->amLoggedInAs($identity);
    $role = $auth->getRole(User::ROLE_USER);
    foreach ($modules as $index => [$permission, $route, $label]) {
        $item = $auth->getPermission($permission . '.index');
        Assert::assertTrue($auth->removeChild($role, $item));
        $auth->invalidateCache();
        try {
            Yii::$app->user->setIdentity($identity);
            Assert::assertFalse(Yii::$app->user->can($permission . '.index', [], false));
            $url = Url::to(['/' . $route . '/index']);
            $I->amOnPage($url);
            $I->seeResponseCodeIs(403);
            $otherRoute = $modules[($index + 1) % count($modules)][1];
            $I->amOnPage(Url::to(['/' . $otherRoute . '/index']));
            $I->seeResponseCodeIs(200);
            $I->dontSeeElement('aside.main-sidebar a[href="' . $url . '"]');
            $I->dontSee(Yii::t('backend', $label), 'aside.main-sidebar');
        } finally {
            Assert::assertTrue($auth->addChild($role, $item));
            $auth->invalidateCache();
            Yii::$app->user->setIdentity($identity);
        }
    }
} finally {
    $migration->down();
}

foreach ($modules as [$permission]) {
    foreach (['index', 'view', 'create', 'update'] as $action) {
        Assert::assertNull($auth->getPermission($permission . '.' . $action));
    }
}
foreach ([User::ROLE_ADMINISTRATOR, User::ROLE_MANAGER, User::ROLE_USER] as $roleName) {
    Assert::assertNotNull($auth->getRole($roleName));
}
