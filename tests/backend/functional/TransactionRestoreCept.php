<?php

use common\helpers\FamilyRelationshipHelper;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\models\Deceased;
use common\models\Disability;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Marriage;
use common\models\Resident;
use common\models\ResidentDisability;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('enforce dedicated transaction restoration without rewriting history or bypassing authorization');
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
    $manager = User::findOne(['username' => 'manager']);
    $user = User::findOne(['username' => 'user']);
    Assert::assertNotNull($manager);
    Assert::assertNotNull($user);
    $I->amLoggedInAs($manager);

    $resident = new Resident(['resident_name' => 'Restore transaction resident']);
    $groom = new Resident(['resident_name' => 'Restore transaction groom']);
    $bride = new Resident(['resident_name' => 'Restore transaction bride']);
    $person = new Resident(['resident_name' => 'Restore transaction death', 'birth_date' => '1950-01-01']);
    $disability = new Disability(['title' => 'Restore transaction disability']);
    $family = new Family(['notes' => 'Restore transaction family']);
    foreach ([$resident, $groom, $bride, $person, $disability, $family] as $model) {
        Assert::assertTrue($model->save(), json_encode($model->getErrors()));
    }
    $pair = new ResidentDisability(['resident_id' => $resident->id, 'disability_id' => $disability->id,
        'notes' => 'Original pair']);
    $member = new FamilyMember(['family_id' => $family->id, 'resident_id' => $resident->id,
        'family_relationship' => FamilyRelationshipHelper::CHILD, 'start_date' => '2020-01-01',
        'end_date' => '2021-01-01', 'notes' => 'Original membership']);
    $marriage = new Marriage(['groom_id' => $groom->id, 'bride_id' => $bride->id,
        'groom_name' => 'Recorded groom', 'bride_name' => 'Recorded bride',
        'marriage_date' => '2020-03-01', 'notes' => 'Original marriage']);
    $death = new Deceased(['resident_id' => $person->id, 'death_date' => '2020-01-01', 'notes' => 'Original death']);
    foreach ([$pair, $member, $marriage, $death] as $record) {
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    }
    foreach ([$pair, $member, $marriage, $death, $family, $resident] as $record) {
        Assert::assertTrue($record->refresh());
        Assert::assertTrue($record->softDelete(), json_encode($record->getErrors()));
    }
    $cases = [
        [$resident, 'resident', 'resident', ['resident_name' => $resident->resident_name], null],
        [$family, 'family', 'family', ['notes' => $family->notes], 'change-head'],
        [$pair, 'resident-disability', 'residentDisability', ['resident_id' => $resident->id], null],
        [$member, 'family-member', 'familyMember', ['family_id' => $family->id], 'transfer'],
        [$marriage, 'marriage', 'marriage', ['groom_id' => $groom->id], 'divorce'],
        [$death, 'deceased', 'deceased', ['resident_id' => $person->id], null],
    ];
    $tracked = [$resident, $family, $pair, $member, $marriage, $death, $groom, $bride, $person, $disability];
    $read = static fn ($record): array => $record::find()->withDeleted()->byId($record->id)->asArray()->one();
    $snapshot = static fn (): array => array_map($read, $tracked);
    $original = $snapshot();

    $I->amLoggedInAs($user);
    foreach ($cases as [$record, $route, $module, $filter]) {
        $I->amOnPage(Url::to(['/' . $route . '/index']));
        $I->seeResponseCodeIs(200);
        foreach (['deleted', 'all'] as $scope) {
            $I->amOnPage(Url::to(['/' . $route . '/index', 'visibility' => $scope]));
            $I->seeResponseCodeIs(403);
        }
        $I->amOnPage(Url::to(['/' . $route . '/view', 'id' => $record->id, 'visibility' => 'deleted']));
        $I->seeResponseCodeIs(403);
    }
    Assert::assertSame($original, $snapshot());

    $I->amLoggedInAs($manager);
    $I->amOnPage(Url::to(['/resident/create']));
    $I->seeResponseCodeIs(200);
    $page = new Crawler($I->grabPageSource());
    $csrf = $page->filter('.resident-form form input[type="hidden"]')->reduce(
        static fn (Crawler $node): bool => $node->attr('name') === $app->request->csrfParam
    );
    Assert::assertCount(1, $csrf);
    $token = [$app->request->csrfParam => $csrf->attr('value')];

    // Archived parents cannot be bypassed by a dedicated restore.
    foreach ([[$pair, 'resident-disability'], [$member, 'family-member']] as [$record, $route]) {
        $I->sendAjaxPostRequest(Url::to(['/' . $route . '/restore', 'id' => $record->id]),
            ['verlock' => $read($record)['verlock']] + $token);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($original, $snapshot());
    }

    foreach ($cases as [$record, $route, $module, $filter, $special]) {
        $I->comment('Dedicated restore: ' . $module);
        $class = get_class($record);
        $name = $record->formName();
        $index = static fn ($scope) => Url::to(['/' . $route . '/index', 'visibility' => $scope,
            $name . 'Search' => $filter]);
        $url = Url::to(['/' . $route . '/restore', 'id' => $record->id]);
        $view = Url::to(['/' . $route . '/view', 'id' => $record->id, 'visibility' => 'deleted']);
        $ordinary = Url::to(['/' . $route . '/view', 'id' => $record->id]);
        $update = Url::to(['/' . $route . '/update', 'id' => $record->id]);
        $delete = Url::to(['/' . $route . '/delete', 'id' => $record->id]);
        $before = $snapshot();
        $previous = $read($record);
        $version = (int) $previous['verlock'];
        $restoreLinks = static fn (Crawler $page) => $page->filter('a[data-method="post"][data-params]')->reduce(
            static fn (Crawler $node): bool => $node->attr('href') === $url
        );
        $hidden = [$update, $delete];
        if ($special !== null) {
            $specialUrl = Url::to(['/' . $route . '/' . $special, 'id' => $record->id]);
            $hidden[] = $specialUrl;
            $I->amOnPage($specialUrl);
            $I->seeResponseCodeIs(404);
        }
        if ($module === 'family') {
            $hidden[] = Url::to(['/family-member/create', 'familyId' => $record->id]);
        }
        foreach (['active', 'deleted', 'all'] as $scope) {
            $I->amOnPage($index($scope));
            $I->seeResponseCodeIs(200);
            $page = new Crawler($I->grabPageSource());
            Assert::assertSame($scope, $page->filter('input[name="visibility"]')->attr('value'));
            Assert::assertCount($scope === 'active' ? 0 : 1, $restoreLinks($page));
        }
        foreach ([$index('deleted'), $view] as $pageUrl) {
            $I->amOnPage($pageUrl);
            $I->seeResponseCodeIs(200);
            $page = new Crawler($I->grabPageSource());
            $links = $restoreLinks($page);
            Assert::assertCount(1, $links);
            Assert::assertSame($version, (int) json_decode($links->attr('data-params'), true)['verlock']);
            foreach ($hidden as $hiddenUrl) {
                Assert::assertCount(0, $page->filter('a')->reduce(
                    static fn (Crawler $node): bool => $node->attr('href') === $hiddenUrl
                ));
            }
        }
        $I->amOnPage($index('invalid'));
        $I->seeResponseCodeIs(400);
        $I->amOnPage($ordinary);
        $I->seeResponseCodeIs(404);
        $I->amOnPage($update);
        $I->seeResponseCodeIs(404);
        $I->amOnPage($url);
        $I->seeResponseCodeIs(405);
        $I->sendAjaxPostRequest($delete, ['verlock' => $version] + $token);
        $I->seeResponseCodeIs(404);
        $I->sendAjaxPostRequest($url, ['verlock' => $version]);
        $I->seeResponseCodeIs(400);
        foreach ([[], ['verlock' => ['1']], ['verlock' => -1]] as $payload) {
            $I->sendAjaxPostRequest($url, $payload + $token);
            $I->seeResponseCodeIs(400);
        }
        $I->sendAjaxPostRequest($url, ['verlock' => $version + 1] + $token);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($before, $snapshot());

        $auth = $app->authManager;
        $role = $auth->getRole(User::ROLE_MANAGER);
        foreach (['viewDeleted', 'restore'] as $action) {
            $permission = $auth->getPermission($module . '.' . $action);
            Assert::assertTrue($auth->removeChild($role, $permission));
            try {
                $auth->invalidateCache();
                $app->user->setIdentity($manager);
                Assert::assertFalse($app->user->can($module . '.' . $action));
                $I->sendAjaxPostRequest($url, ['verlock' => $version] + $token);
                $I->seeResponseCodeIs(403);
                Assert::assertSame($before, $snapshot());
            } finally {
                Assert::assertTrue($auth->addChild($role, $permission));
                $auth->invalidateCache();
                $app->user->setIdentity($manager);
            }
        }
        $I->sendAjaxPostRequest($url, ['verlock' => $version, $name => [
            'notes' => 'Forged notes', 'resident_id' => $groom->id, 'family_id' => 0,
            'marriage_date' => '1900-01-01', 'death_date' => '1900-01-01',
        ]] + $token);
        $I->seeResponseCodeIs(302);
        $after = $read($record);
        Assert::assertSame(0, (int) $after['is_deleted']);
        Assert::assertSame($version + 1, (int) $after['verlock']);
        Assert::assertNull($after['deleted_at']);
        Assert::assertNull($after['deleted_by']);
        Assert::assertSame((int) $manager->id, (int) $after['updated_by']);
        foreach ($previous as $field => $value) {
            if (!in_array($field, ['is_deleted', 'deleted_at', 'deleted_by', 'updated_at', 'updated_by', 'verlock'], true)) {
                Assert::assertSame($value, $after[$field]);
            }
        }
        $expected = $before;
        $expected[array_search($record, $tracked, true)] = $after;
        if ($module === 'marriage') {
            foreach ([$groom, $bride] as $party) {
                $position = array_search($party, $tracked, true);
                $changed = $read($party);
                Assert::assertSame(MaritalStatusHelper::MARRIED, (int) $changed['marital_status']);
                Assert::assertSame((int) $before[$position]['verlock'] + 1, (int) $changed['verlock']);
                $expected[$position] = $changed;
            }
        } elseif ($module === 'deceased') {
            $position = array_search($person, $tracked, true);
            $changed = $read($person);
            Assert::assertSame(LifeStatusHelper::DECEASED, (int) $changed['life_status']);
            Assert::assertSame((int) $before[$position]['verlock'] + 1, (int) $changed['verlock']);
            $expected[$position] = $changed;
        }
        Assert::assertSame($expected, $snapshot());
        $I->sendAjaxPostRequest($url, ['verlock' => $after['verlock']] + $token);
        $I->seeResponseCodeIs(404);
        $I->amOnPage($ordinary);
        $I->seeResponseCodeIs(200);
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
