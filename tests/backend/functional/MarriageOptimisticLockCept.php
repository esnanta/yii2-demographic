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
$I->wantTo('reject stale marriage update and divorce forms without changing history');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();

try {
    $migration->up();
    $identity = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $groom = new Resident(['resident_name' => 'Versioned marriage groom']);
    $bride = new Resident(['resident_name' => 'Versioned marriage bride']);
    foreach ([$groom, $bride] as $resident) {
        Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
    }
    $marriage = new Marriage([
        'groom_id' => $groom->id, 'bride_id' => $bride->id,
        'groom_name' => 'Recorded groom', 'bride_name' => 'Recorded bride',
        'marriage_date' => '2020-03-01', 'notes' => 'Original notes',
    ]);
    Assert::assertTrue($marriage->save(), json_encode($marriage->getErrors()));
    $snapshot = static fn (): array => [
        Marriage::find()->withDeleted()->byId($marriage->id)->asArray()->one(),
        Resident::find()->withDeleted()->andWhere(['id' => [$groom->id, $bride->id]])
            ->orderBy('id')->asArray()->all(),
    ];
    $update = Url::to(['/marriage/update', 'id' => $marriage->id]);
    $divorce = Url::to(['/marriage/divorce', 'id' => $marriage->id]);
    $delete = Url::to(['/marriage/delete', 'id' => $marriage->id]);
    $readVersion = static function (string $url, string $form) use ($I): int {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $input = $page->filter('input[type="hidden"][name="' . $form . '[verlock]"]');
        Assert::assertCount(1, $input);
        return (int) $input->attr('value');
    };
    $I->amOnPage(Url::to(['/marriage/create']));
    $I->seeResponseCodeIs(200);
    $I->dontSeeElement('input[name="Marriage[verlock]"]');
    $a = $readVersion($update, 'Marriage');
    $b = $readVersion($update, 'Marriage');
    $oldDivorce = $readVersion($divorce, 'MarriageDivorceForm');
    Assert::assertSame(0, $a);
    Assert::assertSame($a, $b);
    Assert::assertSame($a, $oldDivorce);
    $before = $snapshot();
    foreach ([[$update, 'Marriage', ['notes' => 'Invalid']],
        [$divorce, 'MarriageDivorceForm', ['divorce_date' => '2021-01-01']]] as [$url, $form, $data]) {
        foreach ([[], ['verlock' => -1], ['verlock' => ['0']], ['verlock' => '1.5'], ['verlock' => 'invalid']] as $version) {
            $I->sendAjaxPostRequest($url, [$form => $data + $version]);
            $I->seeResponseCodeIs(400);
            Assert::assertSame($before, $snapshot());
        }
        $I->sendAjaxPostRequest($url, [$form => 'invalid']);
        $I->seeResponseCodeIs(400);
        Assert::assertSame($before, $snapshot());
    }

    $I->sendAjaxPostRequest($update, ['Marriage' => ['verlock' => $b, 'notes' => 'Concurrent annotation']]);
    $I->seeResponseCodeIs(302);
    $after = $snapshot();
    Assert::assertSame($b + 1, (int) $after[0]['verlock']);
    Assert::assertSame('Concurrent annotation', $after[0]['notes']);
    Assert::assertSame($before[1], $after[1]);
    foreach ([
        [$update, ['Marriage' => ['verlock' => $a, 'notes' => 'Stale annotation']]],
        [$update, ['Marriage' => ['verlock' => $a, 'notes' => 'Concurrent annotation']]],
        [$divorce, ['MarriageDivorceForm' => ['verlock' => $oldDivorce, 'divorce_date' => '2021-01-01']]],
        [$delete, ['verlock' => $a]],
    ] as [$url, $payload]) {
        $I->sendAjaxPostRequest($url, $payload);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($after, $snapshot());
    }
    $fresh = $readVersion($update, 'Marriage');
    Assert::assertSame($b + 1, $fresh);
    $I->sendAjaxPostRequest($update, ['Marriage' => ['verlock' => $fresh, 'notes' => 'Concurrent annotation']]);
    $I->seeResponseCodeIs(302);
    Assert::assertSame($after, $snapshot());

    $a = $readVersion($divorce, 'MarriageDivorceForm');
    $b = $readVersion($divorce, 'MarriageDivorceForm');
    Assert::assertSame($fresh, $a);
    Assert::assertSame($a, $b);
    $I->sendAjaxPostRequest($divorce, ['MarriageDivorceForm' => ['verlock' => $b, 'divorce_date' => '2021-01-01']]);
    $I->seeResponseCodeIs(302);
    $committed = $snapshot();
    Assert::assertSame($b + 1, (int) $committed[0]['verlock']);
    Assert::assertSame('2021-01-01', $committed[0]['divorce_date']);
    foreach ($committed[1] as $index => $resident) {
        Assert::assertSame(MaritalStatusHelper::DIVORCED, (int) $resident['marital_status']);
        Assert::assertSame((int) $after[1][$index]['verlock'] + 1, (int) $resident['verlock']);
    }
    $I->sendAjaxPostRequest($divorce, ['MarriageDivorceForm' => ['verlock' => $a, 'divorce_date' => '2021-02-01']]);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($committed, $snapshot());
    $I->sendAjaxPostRequest($update, ['Marriage' => ['verlock' => $fresh, 'notes' => 'Before divorce']]);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($committed, $snapshot());

    $current = $readVersion($update, 'Marriage');
    Assert::assertSame($b + 1, $current);
    $I->sendAjaxPostRequest($update, ['Marriage' => ['verlock' => $current, 'notes' => 'Reviewed annotation']]);
    $I->seeResponseCodeIs(302);
    $reviewed = $snapshot();
    Assert::assertSame($current + 1, (int) $reviewed[0]['verlock']);
    Assert::assertSame('Reviewed annotation', $reviewed[0]['notes']);
    Assert::assertSame($committed[1], $reviewed[1]);
    foreach ([
        Url::to(['/marriage/view', 'id' => $marriage->id]),
        Url::to(['/marriage/index', 'MarriageSearch' => ['groom_id' => $groom->id]]),
    ] as $url) {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $links = $page->filter('a[data-method="post"][data-params]')->reduce(
            static fn (Crawler $node): bool => $node->attr('href') === $delete
        );
        Assert::assertCount(1, $links);
        Assert::assertSame($current + 1, (int) json_decode($links->attr('data-params'), true)['verlock']);
    }
    $I->sendAjaxPostRequest($delete, ['verlock' => $current + 1]);
    $I->seeResponseCodeIs(302);
    $deleted = $snapshot();
    Assert::assertSame(1, (int) $deleted[0]['is_deleted']);
    Assert::assertSame($current + 2, (int) $deleted[0]['verlock']);
    foreach ([[$update, ['Marriage' => ['verlock' => $current + 1, 'notes' => 'Deleted record']]],
        [$divorce, ['MarriageDivorceForm' => ['verlock' => $current + 1, 'divorce_date' => '2021-02-01']]],
        [$delete, ['verlock' => $current + 1]]] as [$url, $payload]) {
        $I->sendAjaxPostRequest($url, $payload);
        $I->seeResponseCodeIs(404);
        Assert::assertSame($deleted, $snapshot());
    }
} finally {
    $migration->down();
}
