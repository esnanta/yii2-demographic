<?php

use common\helpers\FamilyRelationshipHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\db\ActiveRecord;
use yii\helpers\Url;
use yii\web\Application;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('require valid CSRF tokens for family workflow mutations');

// The Yii2 connector recreates the request component before each request.
// Enable CSRF at beforeRequest rather than changing the shared test config.
$app = Yii::$app;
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

    $save = static function (ActiveRecord $record): void {
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    };

    $head = new Resident(['resident_name' => 'CSRF former head']);
    $successor = new Resident(['resident_name' => 'CSRF successor']);
    $movingResident = new Resident(['resident_name' => 'CSRF moving resident']);
    foreach ([$head, $successor, $movingResident] as $resident) {
        $save($resident);
    }
    $source = new Family(['head_id' => $head->id]);
    $destination = new Family();
    $save($source);
    $save($destination);

    foreach ([$successor, $movingResident] as $resident) {
        $member = new FamilyMember([
            'family_id' => $source->id,
            'resident_id' => $resident->id,
            'family_relationship' => FamilyRelationshipHelper::CHILD,
            'start_date' => date('Y-m-d', strtotime('-10 days')),
        ]);
        $save($member);
    }
    $movingMember = $member;
    $today = date('Y-m-d');

    $snapshot = static function () use ($source, $destination): array {
        $ids = [$source->id, $destination->id];
        return [
            Family::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all(),
            FamilyMember::find()->withDeleted()->andWhere(['family_id' => $ids])->orderBy('id')->asArray()->all(),
        ];
    };

    $workflows = [
        [
            Url::to(['/family-member/transfer', 'id' => $movingMember->id]),
            '.family-member-transfer form',
            ['FamilyMemberTransferForm' => [
                'family_id' => $destination->id,
                'verlock' => $movingMember->verlock,
                'transfer_date' => $today,
                'family_relationship' => FamilyRelationshipHelper::OTHER,
            ]],
        ],
        [
            Url::to(['/family/change-head', 'id' => $source->id]),
            '.family-change-head form',
            ['DynamicModel' => [
                'head_id' => $successor->id,
                'expected_head_id' => $head->id,
                'verlock' => $source->verlock,
            ]],
        ],
    ];

    foreach ($workflows as [$url, $form, $payload]) {
        $before = $snapshot();
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        Assert::assertTrue(Yii::$app->request->enableCsrfValidation);
        Assert::assertSame($before, $snapshot());

        $param = Yii::$app->request->csrfParam;
        $page = new Crawler($I->grabPageSource());
        $input = $page->filter($form . ' input[type="hidden"]')->reduce(
            static fn (Crawler $node): bool => $node->attr('name') === $param
        );
        Assert::assertCount(1, $input);
        $token = $input->attr('value');
        Assert::assertNotEmpty($token);

        $I->comment('Missing and invalid CSRF tokens cannot mutate family records.');
        foreach ([$payload, $payload + [$param => 'invalid-csrf-token']] as $invalid) {
            $I->sendAjaxPostRequest($url, $invalid);
            $I->seeResponseCodeIs(400);
            Assert::assertTrue(Yii::$app->request->enableCsrfValidation);
            Assert::assertSame($before, $snapshot());
        }

        $I->comment('A valid token from the same session permits the workflow.');
        $I->sendAjaxPostRequest($url, $payload + [$param => $token]);
        $I->seeResponseCodeIs(302);
        Assert::assertTrue(Yii::$app->request->enableCsrfValidation);
        Assert::assertNotSame($before, $snapshot());
    }

    $closed = FamilyMember::find()->byId($movingMember->id)->one();
    Assert::assertNotNull($closed);
    Assert::assertSame($today, $closed->end_date);
    Assert::assertSame((int) $source->id, (int) $closed->family_id);
    $current = FamilyMember::find()->byResident($movingResident->id)->current()->all();
    Assert::assertCount(1, $current);
    Assert::assertSame((int) $destination->id, (int) $current[0]->family_id);
    Assert::assertSame($today, $current[0]->start_date);
    Assert::assertSame(2, (int) FamilyMember::find()->byResident($movingResident->id)->count());

    Assert::assertTrue($source->refresh());
    Assert::assertSame((int) $successor->id, (int) $source->head_id);
    $heads = FamilyMember::find()->byFamily($source->id)->current()
        ->andWhere(['family_relationship' => FamilyRelationshipHelper::HEAD])->all();
    Assert::assertCount(1, $heads);
    Assert::assertSame((int) $successor->id, (int) $heads[0]->resident_id);
    Assert::assertTrue(FamilyMember::find()->byFamily($source->id)->byResident($head->id)->current()->exists());
} finally {
    $app->off(Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    $app->request->enableCsrfValidation = false;
    $migration->down();
}
