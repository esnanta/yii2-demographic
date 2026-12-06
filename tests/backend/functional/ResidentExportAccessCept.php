<?php

use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('protect resident export and validate the browser preview workflow');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$crudMigration = new m261201_110000_init_demographic_permissions();
$auth = Yii::$app->authManager;
$addCrud = $auth->getPermission('resident.index') === null;
$record = null;
if ($addCrud) {
    $crudMigration->up();
}
$role = $auth->getRole(User::ROLE_USER);
$permission = $auth->getPermission('resident.create');
$removed = false;
try {
    $user = User::findOne(['username' => 'user']);
    Assert::assertNotNull($user);
    $I->amLoggedInAs($user);
    $I->amOnPage(Url::to(['/resident/index']));
    $I->seeResponseCodeIs(200);
    $I->see('Import Residents', '.resident-index');
    $I->see('Export Residents', '.resident-index');
    Assert::assertTrue($auth->removeChild($role, $permission));
    $removed = true;
    $auth->invalidateCache();
    Yii::$app->user->setIdentity(Yii::$app->user->getIdentity());
    Assert::assertFalse(Yii::$app->user->can('resident.create', [], false));
    Assert::assertTrue(Yii::$app->user->can('resident.index', [], false));
    $I->amOnPage(Url::to(['/resident/index']));
    $I->seeResponseCodeIs(200);
    $I->dontSee('Export Residents', '.resident-index');
    $I->dontSee('Import Residents', '.resident-index');
    $I->amOnPage(Url::to(['/resident/export']));
    $I->seeResponseCodeIs(403);
    foreach (['preview-export', 'download-export'] as $action) {
        $I->sendAjaxPostRequest(Url::to(['/resident/' . $action]));
        $I->seeResponseCodeIs(403);
    }

    Assert::assertTrue($auth->addChild($role, $permission));
    $removed = false;
    $auth->invalidateCache();
    Yii::$app->user->setIdentity(Yii::$app->user->getIdentity());
    Assert::assertTrue(Yii::$app->user->can('resident.create', [], false));
    $record = new Resident(['resident_name' => 'Export access ' . bin2hex(random_bytes(8))]);
    Assert::assertTrue($record->save(), json_encode($record->errors));
    $I->amOnPage(Url::to(['/resident/index']));
    $I->seeResponseCodeIs(200);
    $I->see('Export Residents', '.resident-index');
    $I->seeElement('.resident-index .card-header a + a', ['href' => Url::to(['/resident/export'])]);
    $I->amOnPage(Url::to(['/resident/export']));
    $I->seeResponseCodeIs(200);
    $I->seeElement('select[name="ResidentExportForm[primaryField]"]');
    $I->seeElement('#resident-export-download[disabled]');
    $I->seeNumberOfElements('#resident-export-columns input[type=checkbox]', 18);
    $I->seeNumberOfElements('#resident-export-columns input[checked]', 4);
    $I->seeNumberOfElements('#resident-export-columns', 1);
    $I->seeNumberOfElements('#resident-export-summary-columns', 1);
    $I->seeNumberOfElements('#resident-export-columns label', 18);
    foreach (\backend\models\ResidentExportForm::COLUMNS as $attribute) {
        $id = 'resident-export-column-' . $attribute;
        $I->seeElement('#' . $id, ['name' => 'ResidentExportForm[selectedColumns][]', 'value' => $attribute]);
        $I->see($record->getAttributeLabel($attribute), 'label[for="' . $id . '"]');
    }
    $I->seeElement('label[for="resident-export-all"]');
    $I->seeNumberOfElements('select[name="ResidentExportForm[primaryField]"] option', 7);
    $I->seeElement('#resident-export-optional:not([open])');
    $I->seeElement('input[name="ResidentExportForm[rangeStart]"]');
    $I->seeElement('input[name="ResidentExportForm[rangeEnd]"]');
    foreach (['preview-export', 'download-export'] as $action) {
        $I->amOnPage(Url::to(['/resident/' . $action]));
        $I->seeResponseCodeIs(405);
    }
    $I->sendAjaxPostRequest(Url::to(['/resident/export']));
    $I->seeResponseCodeIs(405);
    $payload = ['ResidentExportForm' => [
        'primaryField' => 'resident_name',
        'rangeStart' => $record->resident_name, 'rangeEnd' => $record->resident_name,
        'selectedColumns' => ['resident_name'],
    ]];
    $I->amOnPage(Url::to(['/resident/export']));
    $I->submitForm('#resident-export-form', [
        'ResidentExportForm[primaryField]' => 'resident_name',
        'ResidentExportForm[rangeStart]' => $record->resident_name,
        'ResidentExportForm[rangeEnd]' => $record->resident_name,
    ], '#resident-export-preview');
    $I->seeResponseCodeIs(200);
    $I->seeElement('#resident-export-summary-count');
    $I->see('1', '#resident-export-summary-count');
    $I->sendAjaxPostRequest(Url::to(['/resident/download-export']), ['ResidentExportForm' => [
        'primaryField' => ['resident_name'], 'rangeStart' => ['bad'], 'rangeEnd' => ['bad'], 'selectedColumns' => [['bad']],
    ]]);
    $I->seeResponseCodeIs(200);
    $I->seeElement('#resident-export-form');
    $I->sendAjaxPostRequest(Url::to(['/resident/download-export']), [
        'ResidentExportForm' => ['primaryField' => 'resident_name', 'rangeStart' => '', 'rangeEnd' => '', 'selectedColumns' => ['resident_name']],
        'residentCount' => 1,
    ]);
    $I->seeResponseCodeIs(200);
    $I->seeElement('#resident-export-form');

    $app = Yii::$app;
    $enableCsrf = static function () use ($app): void {
        $app->request->enableCsrfValidation = true;
    };
    $app->on(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    try {
        foreach (['preview-export', 'download-export'] as $action) {
            $I->sendAjaxPostRequest(Url::to(['/resident/' . $action]), $payload);
            $I->seeResponseCodeIs(400);
        }
    } finally {
        $app->off(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
        $app->request->enableCsrfValidation = false;
    }
} finally {
    if ($record !== null && !$record->getIsNewRecord()) {
        Resident::deleteAll(['id' => $record->id]);
    }
    if ($removed) {
        $auth->addChild($role, $permission);
        $auth->invalidateCache();
        Yii::$app->user->setIdentity(Yii::$app->user->getIdentity());
    }
    if ($addCrud) {
        $crudMigration->down();
    }
}
