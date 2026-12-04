<?php

use common\models\Religion;
use common\models\Resident;
use tests\backend\_pages\LoginPage;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('enforce restricted demographic backend access');

// Starter-kit RBAC fixtures do not contain the project permissions.
// Apply the project permission definitions only for this isolated test.
require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();
$record = null;
$resident = null;

try {
    $record = new Religion(['title' => 'CRUD access test']);
    if (!$record->save()) {
        throw new RuntimeException('Unable to create the access-test record.');
    }
    $resident = new Resident(['resident_name' => 'CRUD access resident']);
    if (!$resident->save()) {
        throw new RuntimeException('Unable to create the access-test resident.');
    }
    $loginPage = LoginPage::openBy($I);
    $loginPage->login('user', 'user');

    $I->amOnPage(Url::to(['/resident/index']));
    $I->seeResponseCodeIs(200);
    $I->amOnPage(Url::to(['/resident/create']));
    $I->seeResponseCodeIs(200);

    $I->amOnPage(Url::to(['/resident/update', 'id' => $resident->id]));
    $I->seeResponseCodeIs(200);
    $I->sendAjaxPostRequest(Url::to(['/resident/delete', 'id' => $resident->id]));
    $I->seeResponseCodeIs(403);
    $I->amOnPage(Url::to(['/religion/index']));
    $I->seeResponseCodeIs(200);
    $I->amOnPage(Url::to(['/religion/view', 'id' => $record->id]));
    $I->seeResponseCodeIs(200);
    $I->amOnPage(Url::to(['/religion/create']));
    $I->seeResponseCodeIs(403);
    $I->amOnPage(Url::to(['/religion/update', 'id' => $record->id]));
    $I->seeResponseCodeIs(403);
    $I->amOnPage(Url::to(['/religion/delete', 'id' => $record->id]));
    $I->seeResponseCodeIs(405);
    $I->sendAjaxPostRequest(Url::to(['/religion/delete', 'id' => $record->id]));
    $I->seeResponseCodeIs(403);
    $I->amOnPage(Url::to(['/timeline-event/index']));
    $I->seeResponseCodeIs(403);
    $I->amOnPage(Url::to(['/user/index']));
    $I->seeResponseCodeIs(403);
    $I->amOnPage(Url::to(['/system/log/index']));
    $I->seeResponseCodeIs(403);
    $I->amOnPage(Url::to(['/religion/index']));
    $I->seeResponseCodeIs(200);
} finally {
    if ($resident !== null && !$resident->getIsNewRecord()) {
        Resident::deleteAll(['id' => $resident->id]);
    }
    if ($record !== null && !$record->getIsNewRecord()) {
        Religion::deleteAll(['id' => $record->id]);
    }
    $migration->down();
}
