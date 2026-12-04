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
$I->wantTo('protect recorded marriage history from ordinary update requests');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();

try {
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $groom = new Resident(['resident_name' => 'History groom']);
    $bride = new Resident(['resident_name' => 'History bride']);
    $replacement = new Resident(['resident_name' => 'History replacement']);
    foreach ([$groom, $bride, $replacement] as $resident) {
        Assert::assertTrue($resident->save());
    }
    $marriage = new Marriage([
        'groom_id' => $groom->id, 'bride_id' => $bride->id,
        'groom_name' => 'Recorded groom', 'bride_name' => 'Recorded bride',
        'proposal_date' => '2020-01-01',
    ]);
    Assert::assertTrue($marriage->save());
    $url = Url::to(['/marriage/update', 'id' => $marriage->id]);
    $snapshot = static fn (): array => [
        Marriage::find()->withDeleted()->byId($marriage->id)->asArray()->one(),
        Resident::find()->withDeleted()->andWhere(['id' => [$groom->id, $bride->id, $replacement->id]])
            ->orderBy('id')->asArray()->all(),
    ];
    $reject = static function (array $data) use ($I, $url, $snapshot): void {
        $before = $snapshot();
        $I->sendAjaxPostRequest($url, ['Marriage' => $data + ['verlock' => $before[0]['verlock']]]);
        $I->seeResponseCodeIs(200);
        Assert::assertSame($before, $snapshot());
        $page = new Crawler($I->grabPageSource());
        Assert::assertContains(Yii::t('common', 'Marriage history cannot be changed through ordinary updates.'),
            $page->filter('.marriage-form .alert.alert-danger li')->each(static fn (Crawler $node): string => $node->text()));
    };

    $I->amOnPage($url);
    $I->seeResponseCodeIs(200);
    $I->seeElement('.marriage-form [name="Marriage[marriage_date]"]');
    $I->dontSeeElement('.marriage-form [name="Marriage[divorce_date]"]');
    $reject(['divorce_date' => '2021-01-01']);

    $I->sendAjaxPostRequest($url, ['Marriage' => [
        'verlock' => $marriage->verlock,
        'bride_id' => $replacement->id, 'bride_name' => 'Recorded replacement',
        'marriage_date' => '2020-03-01',
    ]]);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($marriage->refresh());
    Assert::assertSame((int) $replacement->id, (int) $marriage->bride_id);
    Assert::assertSame('2020-03-01', $marriage->marriage_date);

    $I->amOnPage($url);
    $I->seeResponseCodeIs(200);
    $I->seeElement('.marriage-form [name="Marriage[reception_date]"]');
    $I->seeElement('.marriage-form [name="Marriage[notes]"]');
    foreach (['groom_id', 'bride_id', 'groom_name', 'bride_name', 'proposal_date',
        'proposal_place', 'engagement_date', 'engagement_place', 'marriage_date', 'divorce_date'] as $attribute) {
        $I->dontSeeElement('.marriage-form [name="Marriage[' . $attribute . ']"]');
    }
    foreach (['groom_id' => $bride->id, 'bride_id' => $bride->id, 'groom_name' => 'Forged',
        'bride_name' => 'Forged', 'proposal_date' => '2019-01-01', 'proposal_place' => 'Forged',
        'engagement_date' => '2020-02-01', 'engagement_place' => 'Forged',
        'marriage_date' => '', 'divorce_date' => '2021-01-01'] as $attribute => $value) {
        $reject([$attribute => $value, 'notes' => 'Mixed forged notes']);
    }
    $reject(['groom_id' => ['invalid']]);
    $I->sendAjaxPostRequest($url, ['Marriage' => ['verlock' => $marriage->verlock, 'reception_date' => '2020-04-01', 'reception_place' => 'Venue']]);
    $I->seeResponseCodeIs(302);
    Assert::assertTrue($marriage->refresh());
    Assert::assertSame('2020-04-01', $marriage->reception_date);
    Assert::assertTrue($marriage->divorce('2021-01-01'));

    $I->amOnPage($url);
    $I->seeResponseCodeIs(200);
    foreach (['reception_date', 'reception_place', 'divorce_date'] as $attribute) {
        $I->dontSeeElement('.marriage-form [name="Marriage[' . $attribute . ']"]');
    }
    $I->seeElement('.marriage-form [name="Marriage[notes]"]');
    $reject(['divorce_date' => '']);
    $reject(['divorce_date' => '2021-02-01']);
    $reject(['reception_date' => '2020-04-02']);

    $before = $snapshot();
    $I->sendAjaxPostRequest($url, ['Marriage' => ['verlock' => $marriage->verlock, 'notes' => 'Legitimate annotation',
        'is_deleted' => 1, 'created_by' => 999999, 'updated_by' => 999999]]);
    $I->seeResponseCodeIs(302);
    $after = $snapshot();
    Assert::assertSame('Legitimate annotation', $after[0]['notes']);
    Assert::assertSame((int) $identity->id, (int) $after[0]['updated_by']);
    Assert::assertSame((int) $before[0]['verlock'] + 1, (int) $after[0]['verlock']);
    foreach (['notes', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
        unset($before[0][$attribute], $after[0][$attribute]);
    }
    Assert::assertSame($before, $after);
    Assert::assertSame(MaritalStatusHelper::DIVORCED, (int) Resident::findOne($groom->id)->marital_status);
} finally {
    $migration->down();
}
