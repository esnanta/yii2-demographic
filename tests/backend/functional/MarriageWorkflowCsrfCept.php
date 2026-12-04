<?php

use common\helpers\MaritalStatusHelper;
use common\models\Marriage;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('require a valid CSRF token for the divorce workflow');

// The connector recreates Request before each functional request.
// Enable CSRF locally without changing the shared suite configuration.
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
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $groom = new Resident(['resident_name' => 'CSRF divorce groom']);
    $bride = new Resident(['resident_name' => 'CSRF divorce bride']);
    foreach ([$groom, $bride] as $resident) {
        Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
    }
    $marriage = new Marriage([
        'groom_id' => $groom->id, 'bride_id' => $bride->id,
        'groom_name' => 'Recorded groom', 'bride_name' => 'Recorded bride',
        'marriage_date' => '2020-03-01', 'reception_date' => '2020-04-01',
        'notes' => 'Preserve historical notes',
    ]);
    Assert::assertTrue($marriage->save(), json_encode($marriage->getErrors()));
    $snapshot = static fn (): array => [
        Marriage::find()->withDeleted()->byId($marriage->id)->asArray()->one(),
        Resident::find()->withDeleted()->andWhere(['id' => [$groom->id, $bride->id]])
            ->orderBy('id')->asArray()->all(),
    ];
    $before = $snapshot();
    $url = Url::to(['/marriage/divorce', 'id' => $marriage->id]);
    $payload = ['MarriageDivorceForm' => ['divorce_date' => '2021-01-01', 'verlock' => $marriage->verlock]];

    $I->amOnPage($url);
    $I->seeResponseCodeIs(200);
    Assert::assertTrue($app->request->enableCsrfValidation);
    Assert::assertSame($before, $snapshot());
    $param = $app->request->csrfParam;
    $page = new Crawler($I->grabPageSource());
    $input = $page->filter('.marriage-divorce form input[type="hidden"]')->reduce(
        static fn (Crawler $node): bool => $node->attr('name') === $param
    );
    Assert::assertCount(1, $input);
    $token = $input->attr('value');
    Assert::assertNotEmpty($token);

    foreach ([$payload, $payload + [$param => 'invalid-csrf-token']] as $invalid) {
        $I->sendAjaxPostRequest($url, $invalid);
        $I->seeResponseCodeIs(400);
        Assert::assertTrue($app->request->enableCsrfValidation);
        Assert::assertSame($before, $snapshot());
    }

    $I->sendAjaxPostRequest($url, $payload + [$param => $token]);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($app->request->enableCsrfValidation);
    $after = $snapshot();
    Assert::assertSame('2021-01-01', $after[0]['divorce_date']);
    Assert::assertSame((int) $identity->id, (int) $after[0]['updated_by']);
    Assert::assertSame((int) $before[0]['verlock'] + 1, (int) $after[0]['verlock']);
    foreach (['divorce_date', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
        unset($before[0][$attribute], $after[0][$attribute]);
    }
    Assert::assertSame($before[0], $after[0]);
    foreach ($after[1] as $index => $resident) {
        Assert::assertSame(MaritalStatusHelper::DIVORCED, (int) $resident['marital_status']);
        Assert::assertSame((int) $identity->id, (int) $resident['updated_by']);
        Assert::assertSame((int) $before[1][$index]['verlock'] + 1, (int) $resident['verlock']);
        foreach (['marital_status', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
            unset($before[1][$index][$attribute], $after[1][$index][$attribute]);
        }
    }
    Assert::assertSame($before[1], $after[1]);
} finally {
    $app->off(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    $app->request->enableCsrfValidation = $originalCsrf;
    $migration->down();
}
