<?php

use common\models\ResidentMoveIn;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('select and display demographic event codes without losing older values');

require_once Yii::getAlias('@common/migrations/project/rbac/m261219_130000_add_demographic_event_permissions.php');
$migration = new m261219_130000_add_demographic_event_permissions();
$migration->up();
$record = null;
try {
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);

    foreach ([
        ['resident-move-in', 'ResidentMoveIn', ['movement_scope' => 5, 'destination_family_register_status' => 3]],
        ['resident-move-out', 'ResidentMoveOut', [
            'movement_scope' => 5, 'move_reason' => 7, 'movement_kind' => 4,
            'remaining_family_register_status' => 3, 'moving_family_register_status' => 3,
        ]],
        ['birth', 'Birth', ['birth_type' => 4]],
    ] as [$route, $form, $fields]) {
        $I->amOnPage(Url::to(['/' . $route . '/create']));
        $I->seeResponseCodeIs(200);
        foreach ($fields as $field => $lastCode) {
            $I->seeElement('select[name="' . $form . '[' . $field . ']"] option[value="' . $lastCode . '"]');
        }
        $I->amOnPage(Url::to(['/' . $route . '/index']));
        foreach ($fields as $field => $lastCode) {
            $I->seeElement('select[name="' . $form . 'Search[' . $field . ']"] option[value="' . $lastCode . '"]');
        }
    }

    $record = new ResidentMoveIn([
        'movement_scope' => 99,
        'issued_date' => '2020-01-01',
        'applicant_name' => 'Synthetic event code',
    ]);
    Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    $I->amOnPage(Url::to(['/resident-move-in/update', 'id' => $record->id]));
    $I->seeElement('select[name="ResidentMoveIn[movement_scope]"] option[value="99"][selected]');
    $I->see(Yii::t('common', 'Unknown code: {code}', ['code' => 99]));
    $I->amOnPage(Url::to(['/resident-move-in/view', 'id' => $record->id]));
    $I->see(Yii::t('common', 'Unknown code: {code}', ['code' => 99]));
} finally {
    if ($record !== null && !$record->getIsNewRecord()) {
        ResidentMoveIn::deleteAll(['id' => $record->id]);
    }
    $migration->down();
}
