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
require_once Yii::getAlias('@common/migrations/project/rbac/m261206_160000_add_resident_export_permission.php');
$crudMigration = new m261201_110000_init_demographic_permissions();
$exportMigration = new m261206_160000_add_resident_export_permission();
$auth = Yii::$app->authManager;
$addCrud = $auth->getPermission('resident.index') === null;
$addExport = $auth->getPermission('resident.export') === null;
$record = null;
if ($addCrud) {
    $crudMigration->up();
}
if ($addExport) {
    $exportMigration->up();
}
try {
    $user = User::findOne(['username' => 'user']);
    $manager = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($user);
    Assert::assertNotNull($manager);
    $I->amLoggedInAs($user);
    $I->amOnPage(Url::to(['/resident/index']));
    $I->seeResponseCodeIs(200);
    $I->see('Import Residents', '.resident-index');
    $I->dontSee('Export Residents', '.resident-index');
    $I->amOnPage(Url::to(['/resident/export']));
    $I->seeResponseCodeIs(403);
    foreach (['preview-export', 'download-export'] as $action) {
        $I->sendAjaxPostRequest(Url::to(['/resident/' . $action]));
        $I->seeResponseCodeIs(403);
    }

    $I->amLoggedInAs($manager);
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
    foreach (['preview-export', 'download-export'] as $action) {
        $I->amOnPage(Url::to(['/resident/' . $action]));
        $I->seeResponseCodeIs(405);
    }
    $I->sendAjaxPostRequest(Url::to(['/resident/export']));
    $I->seeResponseCodeIs(405);
    $payload = ['ResidentExportForm' => [
        'primaryField' => 'resident_name',
        'prefix' => $record->resident_name,
        'selectedColumns' => ['resident_name'],
    ]];
    $I->sendAjaxPostRequest(Url::to(['/resident/preview-export']), $payload);
    $I->seeResponseCodeIs(200);
    $I->seeElement('#resident-export-count');
    $I->seeInSource('"count":1');
    $I->sendAjaxPostRequest(Url::to(['/resident/download-export']), ['ResidentExportForm' => [
        'primaryField' => ['resident_name'], 'prefix' => ['bad'], 'selectedColumns' => [['bad']],
    ]]);
    $I->seeResponseCodeIs(200);
    $I->seeElement('#resident-export-form');
    $I->sendAjaxPostRequest(Url::to(['/resident/download-export']), [
        'ResidentExportForm' => ['primaryField' => 'resident_name', 'prefix' => '', 'selectedColumns' => ['resident_name']],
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
    if ($addExport) {
        $exportMigration->down();
    }
    if ($addCrud) {
        $crudMigration->down();
    }
}
