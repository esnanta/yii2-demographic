<?php

use backend\models\search\FamilySearch;
use backend\models\search\FamilyMemberSearch;
use common\helpers\FamilyRelationshipHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('reject stale family and membership forms across ordinary and dedicated workflows');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();

try {
    $migration->up();
    $identity = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $head = new Resident(['resident_name' => 'Versioned family head']);
    $successor = new Resident(['resident_name' => 'Versioned family successor']);
    $moving = new Resident(['resident_name' => 'Versioned moving member']);
    foreach ([$head, $successor, $moving] as $resident) {
        Assert::assertTrue($resident->save(), json_encode($resident->getErrors()));
    }
    $source = new Family(['head_id' => $head->id, 'notes' => 'Original family']);
    $destination = new Family(['notes' => 'Destination family']);
    foreach ([$source, $destination] as $family) {
        Assert::assertTrue($family->save(), json_encode($family->getErrors()));
    }
    foreach ([$successor, $moving] as $resident) {
        $member = new FamilyMember([
            'family_id' => $source->id, 'resident_id' => $resident->id,
            'family_relationship' => FamilyRelationshipHelper::CHILD,
            'start_date' => date('Y-m-d', strtotime('-10 days')), 'notes' => 'Original member',
        ]);
        Assert::assertTrue($member->save(), json_encode($member->getErrors()));
    }
    $ids = [$source->id, $destination->id];
    $snapshot = static fn (): array => [
        Family::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all(),
        FamilyMember::find()->withDeleted()->andWhere(['family_id' => $ids])->orderBy('id')->asArray()->all(),
    ];
    $readVersion = static function (string $url, string $name) use ($I): int {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $input = $page->filter('input[type="hidden"][name="' . $name . '[verlock]"]');
        Assert::assertCount(1, $input);
        return (int) $input->attr('value');
    };

    foreach ([
        [$source, 'family', 'change-head', 'DynamicModel', ['head_id' => $successor->id, 'expected_head_id' => $head->id]],
        [$member, 'family-member', 'transfer', 'FamilyMemberTransferForm', [
            'family_id' => $destination->id, 'transfer_date' => date('Y-m-d'),
            'family_relationship' => FamilyRelationshipHelper::OTHER,
        ]],
    ] as [$record, $module, $action, $formName, $workflow]) {
        $name = $record->formName();
        $update = Url::to(['/' . $module . '/update', 'id' => $record->id]);
        $special = Url::to(['/' . $module . '/' . $action, 'id' => $record->id]);
        $delete = Url::to(['/' . $module . '/delete', 'id' => $record->id]);
        $expected = $readVersion($special, $formName);
        Assert::assertSame($expected, $readVersion($update, $name));
        $before = $snapshot();
        foreach ([[], ['verlock' => ['0']]] as $invalid) {
            $I->sendAjaxPostRequest($special, [$formName => $workflow + $invalid]);
            $I->seeResponseCodeIs(400);
            Assert::assertSame($before, $snapshot());
        }
        $I->sendAjaxPostRequest($update, [$name => ['notes' => 'Missing version']]);
        $I->seeResponseCodeIs(400);
        Assert::assertSame($before, $snapshot());
        $I->sendAjaxPostRequest($update, [$name => ['verlock' => $expected, 'notes' => 'Concurrent annotation']]);
        $I->seeResponseCodeIs(302);
        Assert::assertTrue($record->refresh());
        Assert::assertSame($expected + 1, (int) $record->verlock);
        $after = $snapshot();
        foreach ([
            [$special, [$formName => $workflow + ['verlock' => $expected]]],
            [$update, [$name => ['verlock' => $expected, 'notes' => 'Stale annotation']]],
            [$delete, ['verlock' => $expected]],
        ] as [$url, $payload]) {
            $I->sendAjaxPostRequest($url, $payload);
            $I->seeResponseCodeIs(409);
            Assert::assertSame($after, $snapshot());
        }

        $I->amOnPage(Url::to(['/' . $module . '/view', 'id' => $record->id]));
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $links = $page->filter('a[data-method="post"][data-params]')->reduce(
            static fn (Crawler $node): bool => $node->attr('href') === $delete
        );
        Assert::assertCount(1, $links);
        Assert::assertSame($expected + 1, (int) json_decode($links->attr('data-params'), true)['verlock']);

        $fresh = $readVersion($special, $formName);
        Assert::assertSame($expected + 1, $fresh);
        $I->sendAjaxPostRequest($special, [$formName => $workflow + ['verlock' => $fresh]]);
        $I->seeResponseCodeIs(302);
        Assert::assertTrue($record->refresh());
        Assert::assertSame($fresh + 1, (int) $record->verlock);
    }

    Assert::assertSame((int) $successor->id, (int) $source->head_id);
    $current = FamilyMember::find()->byResident($moving->id)->current()->one();
    Assert::assertNotNull($current);
    Assert::assertSame((int) $destination->id, (int) $current->family_id);
    Assert::assertSame(0, (int) $current->verlock);
    foreach ([new FamilySearch(), new FamilyMemberSearch()] as $search) {
        $provider = $search->search([$search->formName() => ['verlock' => 99]]);
        Assert::assertNotContains('verlock', $search->safeAttributes());
        Assert::assertArrayNotHasKey('verlock', $provider->sort->attributes);
    }
} finally {
    $migration->down();
}
