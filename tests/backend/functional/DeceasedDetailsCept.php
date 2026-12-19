<?php

use common\helpers\FamilyRelationshipHelper;
use common\models\Deceased;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('record optional death details without losing references or bypassing lookup access');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();

try {
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);

    $subject = new Resident(['resident_name' => 'Synthetic deceased details', 'birth_date' => '1950-01-01']);
    $informant = new Resident(['resident_name' => 'Synthetic death informant']);
    $family = new Family();
    foreach ([$subject, $informant, $family] as $model) {
        Assert::assertTrue($model->save(), json_encode($model->getErrors()));
    }
    $member = new FamilyMember([
        'family_id' => $family->id,
        'resident_id' => $subject->id,
        'family_relationship' => FamilyRelationshipHelper::CHILD,
    ]);
    Assert::assertTrue($member->save(), json_encode($member->getErrors()));

    $create = Url::to(['/deceased/create']);
    $I->amOnPage($create);
    $I->seeResponseCodeIs(200);
    foreach (['family_member_id', 'informant_id'] as $field) {
        $I->seeElement('select[name="Deceased[' . $field . ']"]');
    }
    $payload = ['Deceased' => [
        'resident_id' => $subject->id,
        'document_number' => 'DEATH-TEST-1',
        'issued_date' => '2022-01-03',
        'family_member_id' => $member->id,
        'death_date' => '2022-01-01',
        'death_time' => '12:34:56',
        'death_place' => 'Synthetic place',
        'death_cause' => 'Synthetic cause',
        'informant_id' => $informant->id,
        'informant_name' => 'Synthetic reporter',
        'informant_identity_number' => '1234567890123456',
        'informant_relationship' => 'Relative',
        'informant_address' => 'Synthetic address',
    ]];
    $before = Resident::findOne($subject->id)->getAttributes();
    foreach ([
        ['death_time' => '25:01'],
        ['death_time' => '12:60:00'],
        ['family_member_id' => 2147483647],
        ['informant_id' => 2147483647],
    ] as $invalid) {
        $I->sendAjaxPostRequest($create, ['Deceased' => array_replace($payload['Deceased'], $invalid)]);
        $I->seeResponseCodeIs(200);
        Assert::assertFalse(Deceased::find()->byResident((int) $subject->id)->exists());
        Assert::assertSame($before, Resident::findOne($subject->id)->getAttributes());
    }

    $I->sendAjaxPostRequest($create, $payload);
    $I->seeResponseCodeIs(302);
    $record = Deceased::find()->byResident((int) $subject->id)->one();
    Assert::assertNotNull($record);
    foreach ([
        'document_number', 'death_time', 'death_place', 'death_cause', 'informant_name',
        'informant_identity_number', 'informant_relationship', 'informant_address',
    ] as $field) {
        Assert::assertSame($payload['Deceased'][$field], $record->$field, $field);
    }
    Assert::assertSame((int) $member->id, (int) $record->family_member_id);
    Assert::assertSame((int) $informant->id, (int) $record->informant_id);

    $view = Url::to(['/deceased/view', 'id' => $record->id]);
    $update = Url::to(['/deceased/update', 'id' => $record->id]);
    $I->amOnPage($view);
    foreach (['DEATH-TEST-1', 'Synthetic place', 'Synthetic cause', 'Synthetic death informant', 'Synthetic reporter', 'Synthetic address'] as $text) {
        $I->see($text, '.deceased-view');
    }
    $I->amOnPage(Url::to(['/deceased/index', 'DeceasedSearch' => ['resident_id' => $subject->id]]));
    $I->see('DEATH-TEST-1', '.deceased-index');
    $I->amOnPage($update);
    $I->seeElement('select[name="Deceased[family_member_id]"] option[value="' . $member->id . '"][selected]');
    $I->seeElement('select[name="Deceased[informant_id]"] option[value="' . $informant->id . '"][selected]');

    $version = (int) $record->verlock;
    $I->sendAjaxPostRequest($update, ['Deceased' => [
        'verlock' => $version, 'death_time' => '08:09', 'death_cause' => 'Updated cause',
    ]]);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($record->refresh());
    Assert::assertSame('08:09:00', $record->death_time);
    Assert::assertSame('Updated cause', $record->death_cause);
    Assert::assertSame($version + 1, (int) $record->verlock);
    $I->sendAjaxPostRequest($update, ['Deceased' => ['verlock' => $version, 'death_place' => 'Stale change']]);
    $I->seeResponseCodeIs(409);
    Assert::assertTrue($record->refresh());
    Assert::assertSame('Synthetic place', $record->death_place);
    $I->sendAjaxPostRequest($update, ['Deceased' => [
        'verlock' => $record->verlock, 'family_member_id' => '', 'informant_id' => '',
    ]]);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($record->refresh());
    Assert::assertNull($record->family_member_id);
    Assert::assertNull($record->informant_id);
    $I->sendAjaxPostRequest($update, ['Deceased' => [
        'verlock' => $record->verlock, 'family_member_id' => $member->id, 'informant_id' => $informant->id,
    ]]);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($record->refresh());
    Assert::assertSame((int) $member->id, (int) $record->family_member_id);
    Assert::assertSame((int) $informant->id, (int) $record->informant_id);

    Assert::assertTrue($member->refresh());
    Assert::assertTrue($member->softDelete(), json_encode($member->getErrors()));
    Assert::assertTrue($informant->refresh());
    Assert::assertTrue($informant->softDelete(), json_encode($informant->getErrors()));
    $I->amOnPage($update);
    foreach (['family_member_id' => $member->id, 'informant_id' => $informant->id] as $field => $id) {
        $I->seeElement('select[name="Deceased[' . $field . ']"] option[value="' . $id . '"][selected]');
        $I->see(Yii::t('common', 'Unavailable reference: #{id}', ['id' => $id]), '.deceased-form');
    }
    $I->sendAjaxPostRequest($update, ['Deceased' => [
        'verlock' => $record->verlock, 'family_member_id' => $member->id, 'informant_id' => $informant->id,
        'notes' => 'Retain references',
    ]]);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($record->refresh());
    Assert::assertSame((int) $member->id, (int) $record->family_member_id);
    Assert::assertSame((int) $informant->id, (int) $record->informant_id);
    Assert::assertSame('Retain references', $record->notes);

    $auth = Yii::$app->authManager;
    $role = $auth->getRole(User::ROLE_USER);
    foreach ([
        'familyMember.index' => ['family_member_id', '/family-member/reference-search'],
        'resident.index' => ['informant_id', '/resident/reference-search'],
    ] as $permissionName => [$field, $lookup]) {
        $permission = $auth->getPermission($permissionName);
        Assert::assertTrue($auth->removeChild($role, $permission));
        $auth->invalidateCache();
        try {
            Yii::$app->user->setIdentity($identity);
            $I->amOnPage($update);
            $I->seeResponseCodeIs(200);
            $I->seeElement('select[name="Deceased[' . $field . ']"][disabled]');
            $I->sendAjaxGetRequest(Url::to([$lookup, 'q' => 'Synthetic']));
            $I->seeResponseCodeIs(403);
            $before = Deceased::find()->byId($record->id)->asArray()->one();
            $I->sendAjaxPostRequest($create, $payload);
            $I->seeResponseCodeIs(403);
            $I->sendAjaxPostRequest($update, ['Deceased' => ['verlock' => $record->verlock, $field => '']]);
            $I->seeResponseCodeIs(403);
            Assert::assertSame($before, Deceased::find()->byId($record->id)->asArray()->one());
            $I->sendAjaxPostRequest($update, ['Deceased' => ['verlock' => $record->verlock, 'notes' => $permissionName]]);
            $I->seeResponseCodeIs(302);
            Assert::assertTrue($record->refresh());
            Assert::assertSame((int) $member->id, (int) $record->family_member_id);
            Assert::assertSame((int) $informant->id, (int) $record->informant_id);
        } finally {
            Assert::assertTrue($auth->addChild($role, $permission));
            $auth->invalidateCache();
            Yii::$app->user->setIdentity($identity);
        }
    }
} finally {
    $migration->down();
}
