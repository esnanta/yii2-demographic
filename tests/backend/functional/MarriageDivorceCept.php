<?php

use common\helpers\MaritalStatusHelper;
use common\models\Marriage;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('record a divorce through the dedicated marriage workflow');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();

try {
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);

    $groom = new Resident(['resident_name' => 'Divorce workflow groom']);
    $bride = new Resident(['resident_name' => 'Divorce workflow bride']);
    foreach ([$groom, $bride] as $resident) {
        Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
    }
    $marriage = new Marriage([
        'groom_id' => $groom->id,
        'bride_id' => $bride->id,
        'groom_name' => 'Historical groom name',
        'bride_name' => 'Historical bride name',
        'marriage_date' => date('Y-m-d', strtotime('-10 days')),
        'notes' => 'Preserve historical notes',
    ]);
    Assert::assertTrue($marriage->save(), json_encode($marriage->getErrors()));

    $snapshot = static function () use ($marriage, $groom, $bride): array {
        return [
            Marriage::find()->withDeleted()->byId($marriage->id)->asArray()->one(),
            Resident::find()->withDeleted()->andWhere(['id' => [$groom->id, $bride->id]])
                ->orderBy('id')->asArray()->all(),
        ];
    };
    $before = $snapshot();
    $today = date('Y-m-d');
    $viewUrl = Url::to(['/marriage/view', 'id' => $marriage->id]);
    $divorceUrl = Url::to(['/marriage/divorce', 'id' => $marriage->id]);
    $label = Yii::t('common', 'Record divorce');
    $formSelector = '.marriage-divorce form';
    $dateName = 'MarriageDivorceForm[divorce_date]';

    $I->amOnPage($viewUrl);
    $I->seeResponseCodeIs(200);
    $I->seeLink($label, $divorceUrl);
    $I->click($label, '.marriage-view');
    $I->seeResponseCodeIs(200);
    $I->seeElement($formSelector);
    $I->dontSeeElement('.content .alert-success');
    $I->see('Historical groom name', '.marriage-divorce');
    $I->see('Historical bride name', '.marriage-divorce');
    $I->see($marriage->marriage_date, '.marriage-divorce');
    $I->seeElement($formSelector . ' input[name="' . $dateName . '"]');
    $page = new Crawler($I->grabPageSource());
    $fields = $page->filter($formSelector . ' [name]')->each(
        static fn (Crawler $node): string => $node->attr('name')
    );
    $fields = array_values(array_filter($fields, static fn (string $name): bool =>
        $name !== Yii::$app->request->csrfParam));
    Assert::assertSame(['MarriageDivorceForm[verlock]', $dateName], $fields);
    Assert::assertSame($before, $snapshot());

    $I->comment('Reject missing, malformed and invalid dates without changing persisted state.');
    foreach ([[], ['MarriageDivorceForm' => ['divorce_date' => '']],
        ['MarriageDivorceForm' => ['divorce_date' => '2024-02-30']],
        ['MarriageDivorceForm' => ['divorce_date' => ['invalid']]],
        ['MarriageDivorceForm' => ['divorce_date' => ['nested' => ['invalid']]]],
        ['MarriageDivorceForm' => ['divorce_date' => []]],
        ['MarriageDivorceForm' => ['divorce_date' => '2000-01-01']]] as $payload) {
        $payload['MarriageDivorceForm'] = ($payload['MarriageDivorceForm'] ?? []) + ['verlock' => $marriage->verlock];
        $I->sendAjaxPostRequest($divorceUrl, $payload);
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('.content .alert-success');
        Assert::assertSame($before, $snapshot());
        $page = new Crawler($I->grabPageSource());
        Assert::assertGreaterThan(0, $page->filter('.marriage-divorce .alert.alert-danger li')->count());
        if (is_array($payload['MarriageDivorceForm']['divorce_date'] ?? null)) {
            $dateInput = $page->filter($formSelector . ' input[name="' . $dateName . '"]');
            Assert::assertCount(1, $dateInput);
            Assert::assertSame('', $dateInput->attr('value') ?? '');
        }
    }

    $I->comment('Submit the dedicated form and verify the redirect and persisted status.');
    $I->amOnPage($divorceUrl);
    $I->submitForm($formSelector, [$dateName => $today]);
    $I->seeResponseCodeIs(200);
    $I->seeElement('.marriage-view');
    $I->seeInCurrentUrl('marriage/view');
    $I->dontSeeLink($label);
    $I->see(Yii::t('common', 'Divorce successfully recorded.'), '.content .alert-success');
    Assert::assertCount(1, (new Crawler($I->grabPageSource()))->filter('.content .alert-success'));
    $I->amOnPage($viewUrl);
    $I->dontSeeElement('.content .alert-success');

    $after = $snapshot();
    Assert::assertSame($today, $after[0]['divorce_date']);
    Assert::assertSame((int) $before[0]['verlock'] + 1, (int) $after[0]['verlock']);
    foreach (['divorce_date', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
        unset($before[0][$attribute], $after[0][$attribute]);
    }
    Assert::assertSame($before[0], $after[0]);
    foreach ($after[1] as $resident) {
        Assert::assertSame(MaritalStatusHelper::DIVORCED, (int) $resident['marital_status']);
    }
    Assert::assertSame(1, (int) Marriage::find()->byResident((int) $groom->id)->count());

    $committed = $snapshot();
    $I->amOnPage($divorceUrl);
    $I->seeResponseCodeIs(409);
    $I->sendAjaxPostRequest($divorceUrl, ['MarriageDivorceForm' => ['divorce_date' => $today, 'verlock' => $marriage->verlock]]);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($committed, $snapshot());
} finally {
    $migration->down();
}
