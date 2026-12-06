<?php

use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('protect the resident import routes and validate uploads without writing residents');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$auth = Yii::$app->authManager;
$added = $auth->getPermission('resident.create') === null;
if ($added) {
    $migration->up();
}
$role = $auth->getRole(User::ROLE_USER);
$permission = $auth->getPermission('resident.create');
$removed = false;

try {
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $before = (int) Resident::find()->withDeleted()->count();
    $I->amOnPage(Url::to(['/resident/index']));
    $I->seeResponseCodeIs(200);
    $I->see('Import Residents', '.resident-index');
    $I->dontSee('Download Template', '.resident-index');

    $I->amOnPage(Url::to(['/resident/import']));
    $I->seeResponseCodeIs(200);
    $I->see('Download Template', '.resident-import');
    $I->seeElement('input[type=file][name="ResidentImportForm[file]"]');
    $I->dontSeeElement('input[name=token]');
    $I->sendAjaxPostRequest(Url::to(['/resident/validate-import']));
    $I->seeResponseCodeIs(200);
    $I->dontSeeElement('input[name=token]');
    $I->sendAjaxPostRequest(Url::to(['/resident/confirm-import']), ['token' => ['invalid']]);
    $I->seeResponseCodeIs(400);
    $I->sendAjaxPostRequest(Url::to(['/resident/confirm-import']), ['token' => str_repeat('a', 64)]);
    $I->seeResponseCodeIs(409);

    foreach (['validate-import', 'confirm-import', 'cancel-import'] as $action) {
        $I->amOnPage(Url::to(['/resident/' . $action]));
        $I->seeResponseCodeIs(405);
    }
    $I->sendAjaxPostRequest(Url::to(['/resident/import']));
    $I->seeResponseCodeIs(405);
    $I->sendAjaxPostRequest(Url::to(['/resident/download-template']));
    $I->seeResponseCodeIs(405);

    // Temporarily revoke the permission from the ordinary user role only.
    Assert::assertTrue($auth->removeChild($role, $permission));
    $removed = true;
    $auth->invalidateCache();
    // Codeception reuses the web User across requests; clear its per-identity access cache.
    Yii::$app->user->setIdentity(Yii::$app->user->getIdentity());
    Assert::assertFalse(Yii::$app->user->can('resident.create', [], false));
    Assert::assertTrue(Yii::$app->user->can('resident.index', [], false));
    $I->amOnPage(Url::to(['/resident/index']));
    $I->seeResponseCodeIs(200);
    $I->dontSee('Import Residents', '.resident-index');
    $I->dontSee('Download Template', '.resident-index');
    foreach (['import', 'download-template'] as $action) {
        $I->amOnPage(Url::to(['/resident/' . $action]));
        $I->seeResponseCodeIs(403);
    }
    foreach (['validate-import', 'confirm-import', 'cancel-import'] as $action) {
        $I->sendAjaxPostRequest(Url::to(['/resident/' . $action]), ['token' => str_repeat('a', 64)]);
        $I->seeResponseCodeIs(403);
    }
    Assert::assertSame($before, (int) Resident::find()->withDeleted()->count());
} finally {
    if ($removed) {
        $auth->addChild($role, $permission);
        $auth->invalidateCache();
        Yii::$app->user->setIdentity(Yii::$app->user->getIdentity());
    }
    if ($added) {
        $migration->down();
    }
}
