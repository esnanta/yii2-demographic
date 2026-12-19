<?php

use common\helpers\LifeStatusHelper;
use common\models\Deceased;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('enforce death registration access, HTTP methods and implicit restore authorization');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();

try {
    $people = [];
    foreach (['Active death', 'Deleted death', 'New death'] as $name) {
        $resident = new Resident(['resident_name' => 'Death access ' . $name]);
        Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
        $people[] = $resident;
    }
    [$activePerson, $deletedPerson, $newPerson] = $people;
    $active = new Deceased(['resident_id' => $activePerson->id, 'issued_date' => '2020-01-01', 'death_date' => '2020-01-01']);
    $deleted = new Deceased(['resident_id' => $deletedPerson->id, 'issued_date' => '2021-01-01', 'death_date' => '2021-01-01', 'notes' => 'Original history']);
    foreach ([$active, $deleted] as $record) {
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    }
    Assert::assertTrue($deleted->softDelete());
    $ids = array_map(static fn (Resident $person): int => (int) $person->id, $people);
    $snapshot = static fn (): array => [
        Deceased::find()->withDeleted()->andWhere(['resident_id' => $ids])->orderBy('id')->asArray()->all(),
        Resident::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all(),
    ];
    $original = $snapshot();
    $index = Url::to(['/deceased/index']);
    $view = Url::to(['/deceased/view', 'id' => $active->id]);
    $create = Url::to(['/deceased/create']);
    $update = Url::to(['/deceased/update', 'id' => $active->id]);
    $delete = Url::to(['/deceased/delete', 'id' => $active->id]);
    $createPost = ['Deceased' => ['resident_id' => $newPerson->id, 'issued_date' => '2022-01-01', 'death_date' => '2022-01-01']];
    $restorePost = ['Deceased' => ['resident_id' => $deletedPerson->id, 'issued_date' => '2022-01-01', 'death_date' => '2022-01-01', 'notes' => 'Discard submitted correction']];
    $updatePost = ['Deceased' => ['verlock' => $active->verlock, 'notes' => 'Authorized correction']];
    $deletePost = ['verlock' => $active->verlock];

    $I->comment('Guests cannot read or mutate death records.');
    foreach ([$index, $view, $create, $update] as $url) {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $I->seeElement('input[name="LoginForm[username]"]');
        Assert::assertSame($original, $snapshot());
    }
    foreach ([[$create, $createPost], [$create, $restorePost], [$update, $updatePost], [$delete, $deletePost]] as [$url, $post]) {
        $I->sendAjaxPostRequest($url, $post);
        $I->seeResponseCodeIs(302);
        Assert::assertSame(Url::to(['/sign-in/login'], true), Yii::$app->response->headers->get('X-Redirect'));
        Assert::assertSame($original, $snapshot());
    }

    $permissions = ['deceased.index', 'deceased.view', 'deceased.create', 'deceased.update', 'deceased.delete'];
    foreach (['user', 'manager', 'webmaster'] as $username) {
        $identity = User::findOne(['username' => $username]);
        Assert::assertNotNull($identity);
        $I->amLoggedInAs($identity);
        Yii::$app->user->setIdentity($identity);
        foreach ($permissions as $permission) {
            Assert::assertSame($username !== 'user' || $permission !== 'deceased.delete',
                Yii::$app->user->can($permission, [], false), $permission);
        }
        foreach ([$index, $view, $create, $update] as $url) {
            $I->amOnPage($url);
            $I->seeResponseCodeIs(200);
            if ($url === $index) {
                $I->seeElement('.deceased-index a[data-sort="death_date"]');
                $I->dontSeeElement('.deceased-index a[data-sort="burial_date"]');
                $I->seeElement('.deceased-search input[name="DeceasedSearch[burial_date]"]');
            }
            Assert::assertSame($original, $snapshot());
        }
        $I->amOnPage($view);
        if ($username === 'user') {
            $I->dontSeeLink(Yii::t('backend', 'Delete'), $delete);
        } else {
            $I->seeLink(Yii::t('backend', 'Delete'), $delete);
        }
    }

    $identity = User::findOne(['username' => 'user']);
    $I->amLoggedInAs($identity);
    $assertPermissions = static function (?string $missing = null) use ($identity, $permissions): void {
        Assert::assertSame((int) $identity->id, (int) Yii::$app->user->id);
        Yii::$app->user->setIdentity($identity);
        foreach ($permissions as $name) {
            Assert::assertSame($name !== $missing && $name !== 'deceased.delete',
                Yii::$app->user->can($name, [], false), $name);
        }
    };
    $assertPermissions();
    $I->sendAjaxPostRequest($delete, $deletePost);
    $I->seeResponseCodeIs(403);
    Assert::assertSame($original, $snapshot());

    foreach ([
        'deceased.index' => [$index, []],
        'deceased.view' => [$view, []],
        'deceased.create' => [$create, [$createPost, $restorePost]],
        'deceased.update' => [$update, [$updatePost]],
    ] as $name => [$url, $posts]) {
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
            foreach ($posts as $post) {
                $assertPermissions($name);
                $I->sendAjaxPostRequest($url, $post);
                $I->seeResponseCodeIs(403);
                Assert::assertSame($original, $snapshot());
            }
            if ($name === 'deceased.update') {
                $assertPermissions($name);
                $I->amOnPage($create);
                $I->seeResponseCodeIs(200);
                $assertPermissions($name);
                $I->sendAjaxPostRequest($create, $restorePost);
                $I->seeResponseCodeIs(403);
                Assert::assertSame($original, $snapshot());
                $I->amOnPage($view);
                $I->seeResponseCodeIs(200);
                $I->dontSeeLink(Yii::t('backend', 'Update'), $update);
            }
        } finally {
            $auth = Yii::$app->authManager;
            Assert::assertTrue($auth->addChild($role, $permission));
            $auth->invalidateCache();
            $assertPermissions();
        }
    }

    $I->comment('Authorized requests still obey HTTP method and active-record boundaries.');
    foreach ([[$index, []], [$view, []], [$create, $createPost], [$update, $updatePost], [$delete, $deletePost]] as [$url, $post]) {
        foreach (['PUT', 'PATCH', 'DELETE'] as $method) {
            $I->sendAjaxRequest($method, $url, $post);
            $I->seeResponseCodeIs(405);
            Assert::assertSame($original, $snapshot());
        }
        if ($url !== $delete) {
            $I->sendAjaxRequest('HEAD', $url);
            $I->seeResponseCodeIs(200);
        } else {
            $I->amOnPage($url);
            $I->seeResponseCodeIs(405);
            $I->sendAjaxRequest('HEAD', $url);
            $I->seeResponseCodeIs(405);
        }
        Assert::assertSame($original, $snapshot());
    }
    foreach ([$index, $view] as $url) {
        $I->sendAjaxPostRequest($url, $createPost);
        $I->seeResponseCodeIs(405);
        Assert::assertSame($original, $snapshot());
    }
    foreach ([$deleted->id, 0] as $id) {
        foreach (['view', 'update'] as $action) {
            $I->amOnPage(Url::to(['/deceased/' . $action, 'id' => $id]));
            $I->seeResponseCodeIs(404);
            Assert::assertSame($original, $snapshot());
        }
        $I->sendAjaxPostRequest(Url::to(['/deceased/update', 'id' => $id]), $updatePost);
        $I->seeResponseCodeIs(404);
        Assert::assertSame($original, $snapshot());
    }

    $I->comment('Regular users may register, correct and implicitly restore with the required permissions.');
    $I->sendAjaxPostRequest($create, $createPost);
    $I->seeResponseCodeIs(302);
    $created = Deceased::find()->byResident((int) $newPerson->id)->one();
    Assert::assertNotNull($created);
    Assert::assertSame((int) $identity->id, (int) $created->created_by);
    Assert::assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($newPerson->id)->life_status);
    $I->sendAjaxPostRequest($update, $updatePost);
    $I->seeResponseCodeIs(302);
    $corrected = Deceased::findOne($active->id);
    Assert::assertSame('Authorized correction', $corrected->notes);
    Assert::assertSame((int) $active->verlock + 1, (int) $corrected->verlock);
    Assert::assertSame((int) $identity->id, (int) $corrected->updated_by);
    $I->sendAjaxPostRequest($create, $restorePost);
    $I->seeResponseCodeIs(302);
    $restored = Deceased::findOne($deleted->id);
    Assert::assertNotNull($restored);
    Assert::assertSame($deleted->uuid, $restored->uuid);
    Assert::assertSame('2021-01-01', $restored->death_date);
    Assert::assertSame('Original history', $restored->notes);
    Assert::assertSame((int) $deleted->verlock + 1, (int) $restored->verlock);
    Assert::assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($deletedPerson->id)->life_status);

    $I->comment('A manager may cancel a death; a missing or deleted record remains inaccessible.');
    $manager = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($manager);
    $I->amLoggedInAs($manager);
    $I->sendAjaxPostRequest($delete, ['verlock' => $corrected->verlock]);
    $I->seeResponseCodeIs(302);
    $cancelled = Deceased::find()->deleted()->byId($active->id)->one();
    Assert::assertNotNull($cancelled);
    Assert::assertSame((int) $corrected->verlock + 1, (int) $cancelled->verlock);
    Assert::assertSame((int) $manager->id, (int) $cancelled->deleted_by);
    Assert::assertSame(LifeStatusHelper::ALIVE, (int) Resident::findOne($activePerson->id)->life_status);
    $committed = $snapshot();
    foreach ([$active->id, 0] as $id) {
        $I->sendAjaxPostRequest(Url::to(['/deceased/delete', 'id' => $id]), ['verlock' => $cancelled->verlock]);
        $I->seeResponseCodeIs(404);
        Assert::assertSame($committed, $snapshot());
    }
} finally {
    $migration->down();
}
