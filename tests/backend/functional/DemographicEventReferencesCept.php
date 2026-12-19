<?php

use common\helpers\FamilyRelationshipHelper;
use common\models\Birth;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use common\models\ResidentMoveIn;
use common\models\ResidentMoveOut;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Response;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('select and retain demographic event references using authorized lookups');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
require_once Yii::getAlias('@common/migrations/project/rbac/m261219_130000_add_demographic_event_permissions.php');
$baseMigration = new m261201_110000_init_demographic_permissions();
$eventMigration = new m261219_130000_add_demographic_event_permissions();
$baseMigration->up();
$eventMigration->up();

try {
    $save = static function ($record): void {
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    };
    $resident = new Resident(['resident_name' => 'Synthetic event reference']);
    $save($resident);
    $family = new Family();
    $save($family);
    $member = new FamilyMember([
        'family_id' => $family->id,
        'resident_id' => $resident->id,
        'family_relationship' => FamilyRelationshipHelper::CHILD,
    ]);
    $save($member);
    $birth = new Birth([
        'issued_date' => '2020-01-01', 'resident_id' => $resident->id,
        'family_id' => $family->id, 'family_member_id' => $member->id, 'mother_id' => $resident->id,
        'document_number' => 'TEST-BIRTH', 'notes' => 'Synthetic birth filter',
    ]);
    $save($birth);
    $moveIn = new ResidentMoveIn([
        'movement_scope' => 1, 'issued_date' => '2020-01-01',
        'applicant_name' => 'Synthetic applicant', 'destination_family_id' => $family->id,
        'document_number' => 'TEST-MOVE-IN', 'notes' => 'Synthetic move-in filter',
    ]);
    $save($moveIn);
    $moveOut = new ResidentMoveOut([
        'movement_scope' => 1, 'issued_date' => '2020-01-01', 'applicant_id' => $resident->id,
        'document_number' => 'TEST-MOVE-OUT', 'notes' => 'Synthetic move-out filter',
    ]);
    $save($moveOut);

    $lookupUrl = Url::to(['/family-member/reference-search', 'q' => 'Synthetic event reference']);
    $I->amOnPage($lookupUrl);
    $I->seeElement('input[name="LoginForm[username]"]');
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $I->sendAjaxGetRequest($lookupUrl);
    $I->seeResponseCodeIs(200);
    Assert::assertStringContainsString('no-store', (string) Yii::$app->response->headers->get('Cache-Control'));
    $response = json_decode($I->grabPageSource(), true, 512, JSON_THROW_ON_ERROR);
    Assert::assertSame((string) $member->id, $response['results'][0]['id']);
    Assert::assertStringContainsString('Synthetic event reference', $response['results'][0]['text']);
    $I->sendAjaxGetRequest(Url::to(['/family-member/reference-search', 'page' => 0]));
    $I->seeResponseCodeIs(400);
    $I->sendAjaxPostRequest($lookupUrl);
    $I->seeResponseCodeIs(405);
    Yii::$app->response->format = Response::FORMAT_HTML;

    foreach ([
        ['birth', $birth->id, 'Birth', ['resident_id' => $resident->id, 'family_id' => $family->id,
            'family_member_id' => $member->id, 'mother_id' => $resident->id]],
        ['resident-move-in', $moveIn->id, 'ResidentMoveIn', ['destination_family_id' => $family->id]],
        ['resident-move-out', $moveOut->id, 'ResidentMoveOut', ['applicant_id' => $resident->id]],
    ] as [$route, $id, $form, $fields]) {
        $I->amOnPage(Url::to(['/' . $route . '/update', 'id' => $id]));
        $I->seeResponseCodeIs(200);
        foreach ($fields as $attribute => $value) {
            $I->seeElement('select[name="' . $form . '[' . $attribute . ']"] option[value="' . $value . '"][selected]');
        }
        $I->amOnPage(Url::to(['/' . $route . '/index']));
        foreach ($fields as $attribute => $value) {
            $I->seeElement('select[name="' . $form . 'Search[' . $attribute . ']"]');
        }
    }

    foreach ([
        ['birth', 'BirthSearch', 'birth', $birth, 'family_member_id'],
        ['resident-move-in', 'ResidentMoveInSearch', 'move-in', $moveIn, 'destination_family_id'],
        ['resident-move-out', 'ResidentMoveOutSearch', 'move-out', $moveOut, 'movement_kind'],
    ] as [$route, $form, $id, $record, $advancedField]) {
        $params = ['document_number' => $record->document_number, 'notes' => $record->notes, 'issued_date_from' => '2019-01-01'];
        $I->amOnPage(Url::to(['/' . $route . '/index', $form => $params]));
        $I->seeResponseCodeIs(200);
        $I->see($record->document_number, '.grid-view');
        $I->seeElement('details[open] [name="' . $form . '[' . $advancedField . ']"]');
        $I->seeElement('details[open] input[name="' . $form . '[document_number]"][value="' . $record->document_number . '"]');
        $I->seeElement('#' . $id . '-applied-filters input[name="' . $form . '[notes]"][value="' . $record->notes . '"]');
        $I->seeElement('#' . $id . '-applied-filters input[name="' . $form . '[issued_date_from]"][value="2019-01-01"]');
        Assert::assertStringContainsString('#' . $id . '-applied-filters input', $I->grabPageSource());
        $I->dontSeeElement('.grid-view a[data-sort="notes"]');
        $I->amOnPage(Url::to(['/' . $route . '/view', 'id' => $record->id]));
        $I->see($record->notes);
        $params['notes'] = 'no matching synthetic record';
        $I->amOnPage(Url::to(['/' . $route . '/index', $form => $params]));
        $I->dontSee($record->document_number, '.grid-view');
    }
    $I->amOnPage(Url::to(['/birth/index', 'BirthSearch' => ['birth_type' => 99]]));
    $I->seeElement('details select[name="BirthSearch[birth_type]"] option[value="99"][selected]');
    $I->see(Yii::t('common', 'Unknown code: {code}', ['code' => 99]));

    $payload = [
        'verlock' => $birth->verlock,
        'Birth' => [
            'issued_date' => '',
            'resident_id' => $resident->id,
            'family_id' => $family->id,
            'family_member_id' => $member->id,
            'mother_id' => $resident->id,
            'notes' => 'Synthetic reference update',
        ],
    ];
    $updateUrl = Url::to(['/birth/update', 'id' => $birth->id]);
    $I->sendAjaxPostRequest($updateUrl, $payload);
    $I->seeResponseCodeIs(200);
    Assert::assertMatchesRegularExpression(
        '~<select[^>]*name="Birth\[family_member_id\]"[^>]*>.*?<option value="' . $member->id . '" selected>~s',
        $I->grabPageSource()
    );
    Assert::assertTrue($birth->refresh());
    Assert::assertSame('2020-01-01', $birth->issued_date);
    $payload['Birth']['issued_date'] = '2020-01-01';
    $I->sendAjaxPostRequest($updateUrl, $payload);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($birth->refresh());
    Assert::assertSame('Synthetic reference update', $birth->notes);
    Assert::assertSame((int) $member->id, (int) $birth->family_member_id);
    $I->amOnPage(Url::to(['/birth/view', 'id' => $birth->id]));
    $I->see('Synthetic event reference', '.birth-view');

    $auth = Yii::$app->authManager;
    $role = $auth->getRole(User::ROLE_USER);
    foreach (['familyMember.index', 'resident.index', 'family.index'] as $name) {
        $permission = $auth->getPermission($name);
        Assert::assertTrue($auth->removeChild($role, $permission));
        $auth->invalidateCache();
        try {
            Yii::$app->user->setIdentity($identity);
            $I->sendAjaxGetRequest($lookupUrl);
            $I->seeResponseCodeIs(403);
            if ($name === 'family.index') {
                $I->amOnPage(Url::to(['/resident-move-in/index', 'ResidentMoveInSearch' => ['destination_family_id' => $family->id]]));
                $I->seeResponseCodeIs(200);
                $I->seeElement('details select[name="ResidentMoveInSearch[destination_family_id]"][disabled]');
                $I->seeElement('details input[name="ResidentMoveInSearch[destination_family_id]"][value="' . $family->id . '"]');
            }
            [$attribute, $value] = match ($name) {
                'familyMember.index' => ['family_member_id', $member->id],
                'family.index' => ['family_id', $family->id],
                'resident.index' => ['mother_id', $resident->id],
            };
            $I->amOnPage(Url::to(['/birth/index', 'BirthSearch' => [$attribute => $value]]));
            $I->seeResponseCodeIs(200);
            $I->seeElement('details select[name="BirthSearch[' . $attribute . ']"][disabled]');
            $I->seeElement('details input[name="BirthSearch[' . $attribute . ']"][value="' . $value . '"]');
        } finally {
            Assert::assertTrue($auth->addChild($role, $permission));
            $auth->invalidateCache();
            Yii::$app->user->setIdentity($identity);
        }
    }

    Resident::updateAll(['is_deleted' => 1], ['id' => $resident->id]);
    Yii::$app->response->format = Response::FORMAT_HTML;
    $I->amOnPage(Url::to(['/birth/update', 'id' => $birth->id]));
    $I->seeElement('select[name="Birth[resident_id]"] option[value="' . $resident->id . '"][selected]');
    $I->see(Yii::t('common', 'Unavailable reference: #{id}', ['id' => $resident->id]));
} finally {
    $eventMigration->down();
    $baseMigration->down();
}
