<?php

use common\helpers\MaritalStatusHelper;
use common\models\Marriage;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('enforce divorce workflow authorization, methods and input boundaries');

// Project permissions are absent from the starter-kit fixtures.
require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();

try {
    $people = [];
    foreach (['Groom', 'Bride', 'Replacement', 'Proposal', 'Engagement', 'Deleted', 'Divorced'] as $name) {
        $resident = new Resident(['resident_name' => 'Divorce access ' . $name]);
        Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
        $people[] = $resident;
    }
    [$groom, $bride, $replacement, $proposalParty, $engagementParty, $deletedParty, $divorcedParty] = $people;
    $createMarriage = static function (Resident $party, array $attributes): Marriage {
        $marriage = new Marriage($attributes + [
            'groom_id' => $party->id,
            'groom_name' => $party->resident_name,
            'bride_name' => 'Historical external spouse',
        ]);
        Assert::assertTrue($marriage->save(), json_encode($marriage->getErrors()));
        Assert::assertTrue($marriage->refresh());
        return $marriage;
    };
    $marriage = $createMarriage($groom, [
        'bride_id' => $bride->id, 'bride_name' => 'Historical bride',
        'marriage_date' => '2020-03-01', 'reception_date' => '2020-04-01',
        'notes' => 'Original historical notes',
    ]);
    $proposal = $createMarriage($proposalParty, ['proposal_date' => '2020-01-01']);
    $engagement = $createMarriage($engagementParty, ['engagement_date' => '2020-02-01']);
    $deleted = $createMarriage($deletedParty, ['marriage_date' => '2020-03-01']);
    Assert::assertTrue($deleted->softDelete());
    $divorced = $createMarriage($divorcedParty, ['marriage_date' => '2020-03-01', 'divorce_date' => '2021-01-01']);

    $residentIds = array_map(static fn (Resident $person): int => (int) $person->id, $people);
    $marriageIds = array_map(static fn (Marriage $record): int => (int) $record->id,
        [$marriage, $proposal, $engagement, $deleted, $divorced]);
    $snapshot = static fn (): array => [
        Marriage::find()->withDeleted()->andWhere(['id' => $marriageIds])->orderBy('id')->indexBy('id')->asArray()->all(),
        Resident::find()->withDeleted()->andWhere(['id' => $residentIds])->orderBy('id')->indexBy('id')->asArray()->all(),
    ];
    $original = $snapshot();
    $url = Url::to(['/marriage/divorce', 'id' => $marriage->id]);
    $viewUrl = Url::to(['/marriage/view', 'id' => $marriage->id]);
    $label = Yii::t('common', 'Record divorce');
    $post = ['MarriageDivorceForm' => ['divorce_date' => '2021-01-01', 'verlock' => $marriage->verlock]];

    $I->comment('Guests cannot open or submit the divorce workflow.');
    $I->amOnPage($url);
    $I->seeResponseCodeIs(200);
    $I->seeElement('input[name="LoginForm[username]"]');
    Assert::assertSame($original, $snapshot());
    // Yii redirects unauthenticated AJAX requests to the configured login URL.
    $I->sendAjaxPostRequest($url, $post);
    $I->seeResponseCodeIs(302);
    $redirect = Yii::$app->response->headers->get('X-Redirect');
    Assert::assertNotEmpty($redirect);
    Assert::assertSame(Url::to(['/sign-in/login'], true), $redirect);
    Assert::assertSame($original, $snapshot());

    $I->comment('All authorized fixture roles may open the form without mutation.');
    foreach (['user', 'manager', 'webmaster'] as $username) {
        $identity = User::findOne(['username' => $username]);
        Assert::assertNotNull($identity);
        $I->amLoggedInAs($identity);
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $I->seeElement('.marriage-divorce form');
        Assert::assertSame($original, $snapshot());
    }

    $identity = User::findOne(['username' => 'user']);
    $I->amLoggedInAs($identity);
    $permissions = ['marriage.update', 'marriage.view'];
    $assertPermissions = static function (?string $missing = null) use ($identity, $permissions): void {
        Assert::assertSame((int) $identity->id, (int) Yii::$app->user->id);
        // Clear cached access decisions on the reused User component.
        Yii::$app->user->setIdentity($identity);
        foreach ($permissions as $name) {
            Assert::assertSame($name !== $missing, Yii::$app->user->can($name, [], false), $name);
        }
    };
    $assertPermissions();

    foreach ($permissions as $name) {
        $I->comment('Reject GET and POST without ' . $name);
        $auth = Yii::$app->authManager;
        $role = $auth->getRole(User::ROLE_USER);
        $permission = $auth->getPermission($name);
        Assert::assertNotNull($role);
        Assert::assertNotNull($permission);
        Assert::assertTrue($auth->removeChild($role, $permission));
        $auth->invalidateCache();
        try {
            $assertPermissions($name);
            $I->amOnPage($url);
            $I->seeResponseCodeIs(403);
            Assert::assertSame($original, $snapshot());
            $assertPermissions($name);
            $I->sendAjaxPostRequest($url, $post);
            $I->seeResponseCodeIs(403);
            Assert::assertSame($original, $snapshot());
            if ($name === 'marriage.update') {
                $I->amOnPage($viewUrl);
                $I->seeResponseCodeIs(200);
                $I->dontSeeLink($label);
                Assert::assertSame($original, $snapshot());
            }
        } finally {
            $auth = Yii::$app->authManager;
            Assert::assertTrue($auth->addChild($role, $permission));
            $auth->invalidateCache();
            $assertPermissions();
        }
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $I->seeElement('.marriage-divorce form');
        Assert::assertSame($original, $snapshot());
    }
    $I->amOnPage($viewUrl);
    $I->seeLink($label, $url);

    $I->comment('HEAD is read-only; unsupported methods cannot perform a divorce.');
    $I->sendAjaxRequest('HEAD', $url);
    $I->seeResponseCodeIs(200);
    Assert::assertSame($original, $snapshot());
    foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
        $I->sendAjaxRequest($method, $url, $post);
        $I->seeResponseCodeIs(405);
        Assert::assertSame($original, $snapshot());
    }

    $I->comment('Reject ineligible and missing records on both GET and POST.');
    Assert::assertNull(Marriage::find()->withDeleted()->byId(0)->one());
    foreach ([
        [$proposal->id, 409], [$engagement->id, 409], [$divorced->id, 409],
        [$deleted->id, 404], [0, 404],
    ] as [$id, $status]) {
        $ineligibleUrl = Url::to(['/marriage/divorce', 'id' => $id]);
        $I->amOnPage($ineligibleUrl);
        $I->seeResponseCodeIs($status);
        Assert::assertSame($original, $snapshot());
        $I->sendAjaxPostRequest($ineligibleUrl, $post);
        $I->seeResponseCodeIs($status);
        Assert::assertSame($original, $snapshot());
    }

    $I->comment('Forged attributes cannot alter the source, another marriage or resident history.');
    $forged = [
        'groom_id' => $replacement->id, 'bride_id' => $replacement->id,
        'groom_name' => 'Forged groom', 'bride_name' => 'Forged bride',
        'marriage_date' => '2010-01-01', 'reception_date' => '2010-02-01',
        'notes' => 'Forged notes', 'id' => $proposal->id,
        'uuid' => 'forged-uuid', 'is_deleted' => 1,
        'created_by' => 999999, 'updated_by' => 999999,
        'marital_status' => 999,
    ];
    // Neither extra form attributes nor separate ActiveRecord payloads may be loaded.
    $payload = [
        'MarriageDivorceForm' => $post['MarriageDivorceForm'] + $forged,
        'Marriage' => $forged + ['divorce_date' => '2022-01-01'],
        'Resident' => ['marital_status' => 999],
    ];
    $I->sendAjaxPostRequest($url, $payload);
    $I->seeResponseCodeIs(302);
    $after = $snapshot();
    Assert::assertSame('2021-01-01', $after[0][$marriage->id]['divorce_date']);
    Assert::assertSame((int) $identity->id, (int) $after[0][$marriage->id]['updated_by']);
    Assert::assertSame((int) $original[0][$marriage->id]['verlock'] + 1, (int) $after[0][$marriage->id]['verlock']);
    foreach (['divorce_date', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
        unset($original[0][$marriage->id][$attribute], $after[0][$marriage->id][$attribute]);
    }
    Assert::assertSame($original[0], $after[0]);
    foreach ([$groom->id, $bride->id] as $id) {
        Assert::assertSame(MaritalStatusHelper::DIVORCED, (int) $after[1][$id]['marital_status']);
        Assert::assertSame((int) $identity->id, (int) $after[1][$id]['updated_by']);
        Assert::assertSame((int) $original[1][$id]['verlock'] + 1, (int) $after[1][$id]['verlock']);
        foreach (['marital_status', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
            unset($original[1][$id][$attribute], $after[1][$id][$attribute]);
        }
    }
    Assert::assertSame($original[1], $after[1]);
    Assert::assertSame(1, (int) Marriage::find()->byResident((int) $groom->id)->count());
    $committed = $snapshot();
    $I->amOnPage($viewUrl);
    $I->seeResponseCodeIs(200);
    $I->dontSeeLink($label);
    $I->sendAjaxPostRequest($url, $post);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($committed, $snapshot());
} finally {
    $migration->down();
}
