<?php

use common\helpers\LifeStatusHelper;
use common\models\Deceased;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('require valid CSRF tokens and reject malformed death workflow submissions');

$app = Yii::$app;
$originalCsrf = $app->request->enableCsrfValidation;
$enableCsrf = static function () use ($app): void {
    $app->request->enableCsrfValidation = true;
};
$app->on(Application::EVENT_BEFORE_REQUEST, $enableCsrf);

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();

try {
    $migration->up();
    $identity = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $people = [];
    foreach (['New', 'Active', 'Deleted'] as $name) {
        $resident = new Resident(['resident_name' => 'Death CSRF ' . $name, 'birth_date' => '1950-01-01']);
        Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
        $people[] = $resident;
    }
    [$newPerson, $activePerson, $deletedPerson] = $people;
    $active = new Deceased(['resident_id' => $activePerson->id, 'issued_date' => '2020-01-01', 'death_date' => '2020-01-01']);
    $deleted = new Deceased([
        'resident_id' => $deletedPerson->id, 'issued_date' => '2021-01-01', 'death_date' => '2021-01-01', 'notes' => 'Original history',
    ]);
    foreach ([$active, $deleted] as $record) {
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    }
    Assert::assertTrue($deleted->softDelete());
    $ids = array_map(static fn (Resident $resident): int => (int) $resident->id, $people);
    $snapshot = static fn (): array => [
        Deceased::find()->withDeleted()->andWhere(['resident_id' => $ids])->orderBy('id')->asArray()->all(),
        Resident::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all(),
    ];
    $create = Url::to(['/deceased/create']);
    $update = Url::to(['/deceased/update', 'id' => $active->id]);
    $delete = Url::to(['/deceased/delete', 'id' => $active->id]);
    $createPost = ['Deceased' => ['resident_id' => $newPerson->id, 'issued_date' => '2022-01-03', 'death_date' => '2022-01-01']];
    $restorePost = ['Deceased' => [
        'resident_id' => $deletedPerson->id, 'issued_date' => '2023-01-01', 'death_date' => '2023-01-01', 'notes' => 'Discard submitted notes',
    ]];
    $updatePost = ['Deceased' => ['verlock' => $active->verlock, 'issued_date' => '2020-01-03', 'notes' => 'Corrected notes']];
    $before = $snapshot();

    $I->amOnPage($create);
    $I->seeResponseCodeIs(200);
    $I->seeElement('input[type="date"][name="Deceased[issued_date]"]');

    // A token rendered by the update form also authorizes the same-session delete POST.
    $I->amOnPage($update);
    $I->seeResponseCodeIs(200);
    $I->seeElement('input[type="date"][name="Deceased[issued_date]"][value="2020-01-01"]');
    Assert::assertTrue($app->request->enableCsrfValidation);
    Assert::assertSame($before, $snapshot());
    $param = $app->request->csrfParam;
    $page = new Crawler($I->grabPageSource());
    $input = $page->filter('.deceased-form form input[type="hidden"]')->reduce(
        static fn (Crawler $node): bool => $node->attr('name') === $param
    );
    Assert::assertCount(1, $input);
    $token = $input->attr('value');
    Assert::assertNotEmpty($token);
    $csrf = [$param => $token];

    $I->comment('Every mutation requires a valid token, including implicit restore.');
    foreach ([
        [$create, $createPost], [$create, $restorePost], [$update, $updatePost],
        [$delete, ['verlock' => $active->verlock]],
    ] as [$url, $payload]) {
        foreach ([$payload, $payload + [$param => 'invalid-csrf-token']] as $invalid) {
            $I->sendAjaxPostRequest($url, $invalid);
            $I->seeResponseCodeIs(400);
            Assert::assertTrue($app->request->enableCsrfValidation);
            Assert::assertSame($before, $snapshot());
        }
    }

    $I->comment('A valid CSRF token does not authorize malformed form data.');
    $malformed = [
        [$create, []],
        [$create, ['Deceased' => 'invalid']],
        [$create, ['Deceased' => ['resident_id' => ['invalid'], 'death_date' => '2022-01-01']]],
        [$update, ['Deceased' => 'invalid']],
    ];
    foreach ([
        'document_number', 'issued_date', 'family_member_id', 'death_date', 'death_time',
        'death_place', 'death_cause', 'burial_date', 'burial_place', 'informant_id',
        'informant_name', 'informant_identity_number', 'informant_relationship', 'informant_address', 'notes',
    ] as $field) {
        $malformed[] = [$create, ['Deceased' => array_replace($createPost['Deceased'], [$field => ['invalid']])]];
        $malformed[] = [$create, ['Deceased' => array_replace($restorePost['Deceased'], [$field => ['invalid']])]];
        $malformed[] = [$update, ['Deceased' => array_replace($updatePost['Deceased'], [$field => ['invalid']])]];
    }
    foreach ([null, '', -1, '1.5', 'invalid', ['invalid'], '2147483648'] as $version) {
        $malformed[] = [$update, ['Deceased' => ['verlock' => $version, 'notes' => 'Invalid version']]];
        $malformed[] = [$delete, ['verlock' => $version]];
    }
    foreach ($malformed as [$url, $payload]) {
        $I->sendAjaxPostRequest($url, $payload + $csrf);
        $I->seeResponseCodeIs(400);
        Assert::assertTrue($app->request->enableCsrfValidation);
        Assert::assertSame($before, $snapshot());
    }

    $missingIssuedDate = $createPost;
    unset($missingIssuedDate['Deceased']['issued_date']);
    $invalidIssuedDates = [[$create, $missingIssuedDate]];
    foreach (['', '2022-02-30', '0999-12-31'] as $date) {
        $invalidIssuedDates[] = [$create, ['Deceased' => array_replace($createPost['Deceased'], ['issued_date' => $date])]];
        $invalidIssuedDates[] = [$update, ['Deceased' => array_replace($updatePost['Deceased'], ['issued_date' => $date])]];
    }
    foreach ($invalidIssuedDates as [$url, $payload]) {
        $I->sendAjaxPostRequest($url, $payload + $csrf);
        $I->seeResponseCodeIs(200);
        Assert::assertSame($before, $snapshot());
    }

    // Well-formed but invalid business dates remain ordinary form validation errors.
    foreach (['1949-01-01', '2022-02-30', date('Y-m-d', strtotime('+1 day'))] as $date) {
        foreach ([
            [$create, ['Deceased' => array_replace($createPost['Deceased'], ['death_date' => $date])]],
            [$update, ['Deceased' => $updatePost['Deceased'] + ['death_date' => $date]]],
        ] as [$url, $payload]) {
            $I->sendAjaxPostRequest($url, $payload + $csrf);
            $I->seeResponseCodeIs(200);
            Assert::assertSame($before, $snapshot());
        }
    }
    foreach ([
        [$update, ['Deceased' => ['verlock' => (int) $active->verlock + 1, 'notes' => 'Stale']]],
        [$delete, ['verlock' => (int) $active->verlock + 1]],
    ] as [$url, $payload]) {
        $I->sendAjaxPostRequest($url, $payload + $csrf);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($before, $snapshot());
    }

    $I->comment('Valid same-session tokens permit authorized mutations.');
    $I->sendAjaxPostRequest($create, $createPost + $csrf);
    $I->seeResponseCodeIs(302);
    $created = Deceased::find()->byResident((int) $newPerson->id)->one();
    Assert::assertNotNull($created);
    Assert::assertSame('2022-01-01', $created->death_date);
    Assert::assertSame('2022-01-03', $created->issued_date);
    Assert::assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($newPerson->id)->life_status);
    $I->amOnPage(Url::to(['/deceased/view', 'id' => $created->id]));
    $I->see('2022-01-03', '.deceased-view');
    $I->amOnPage(Url::to(['/deceased/index', 'DeceasedSearch' => ['resident_id' => $newPerson->id]]));
    $I->see('2022-01-03', '.deceased-index');

    $I->sendAjaxPostRequest($update, $updatePost + $csrf);
    $I->seeResponseCodeIs(302);
    $corrected = Deceased::findOne($active->id);
    Assert::assertNotNull($corrected);
    Assert::assertSame('Corrected notes', $corrected->notes);
    Assert::assertSame('2020-01-03', $corrected->issued_date);
    Assert::assertSame((int) $active->verlock + 1, (int) $corrected->verlock);

    $I->sendAjaxPostRequest($create, $restorePost + $csrf);
    $I->seeResponseCodeIs(302);
    $restored = Deceased::findOne($deleted->id);
    Assert::assertNotNull($restored);
    Assert::assertSame($deleted->uuid, $restored->uuid);
    Assert::assertSame('2021-01-01', $restored->death_date);
    Assert::assertSame('Original history', $restored->notes);
    Assert::assertSame((int) $deleted->verlock + 1, (int) $restored->verlock);
    Assert::assertSame(LifeStatusHelper::DECEASED, (int) Resident::findOne($deletedPerson->id)->life_status);

    $I->sendAjaxPostRequest($delete, ['verlock' => $corrected->verlock] + $csrf);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($app->request->enableCsrfValidation);
    $cancelled = Deceased::find()->deleted()->byId($active->id)->one();
    Assert::assertNotNull($cancelled);
    Assert::assertSame((int) $corrected->verlock + 1, (int) $cancelled->verlock);
    Assert::assertSame(LifeStatusHelper::ALIVE, (int) Resident::findOne($activePerson->id)->life_status);
} finally {
    $app->off(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    $app->request->enableCsrfValidation = $originalCsrf;
    $migration->down();
}
