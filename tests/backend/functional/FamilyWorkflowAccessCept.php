<?php

use common\helpers\FamilyRelationshipHelper;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Resident;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('enforce family transfer and change-head workflow access');

// The existing Yii2 functional suite rolls back each test. Starter-kit
// fixtures omit project permissions, so apply them for this test only.
require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();

try {
    $save = static function (ActiveRecord $record): void {
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    };

    $formerHead = new Resident(['resident_name' => 'Workflow former head']);
    $successor = new Resident(['resident_name' => 'Workflow successor']);
    $movingResident = new Resident(['resident_name' => 'Workflow moving resident']);
    foreach ([$formerHead, $successor, $movingResident] as $resident) {
        $save($resident);
    }

    $source = new Family(['head_id' => $formerHead->id]);
    $destination = new Family();
    $save($source);
    $save($destination);

    $start = date('Y-m-d', strtotime('-10 days'));
    $today = date('Y-m-d');
    foreach ([$successor, $movingResident] as $resident) {
        $member = new FamilyMember([
            'family_id' => $source->id,
            'resident_id' => $resident->id,
            'family_relationship' => FamilyRelationshipHelper::CHILD,
            'start_date' => $start,
        ]);
        $save($member);
    }
    $movingMember = $member;
    $headMember = FamilyMember::find()->byFamily($source->id)->current()
        ->andWhere(['family_relationship' => FamilyRelationshipHelper::HEAD])->one();
    Assert::assertNotNull($headMember);

    $transferUrl = Url::to(['/family-member/transfer', 'id' => $movingMember->id]);
    $changeHeadUrl = Url::to(['/family/change-head', 'id' => $source->id]);
    $transferPost = ['FamilyMemberTransferForm' => [
        'family_id' => $destination->id,
        'verlock' => $movingMember->verlock,
        'transfer_date' => $today,
        'family_relationship' => FamilyRelationshipHelper::OTHER,
    ]];
    $changeHeadPost = ['DynamicModel' => [
        'head_id' => $successor->id,
        'expected_head_id' => $formerHead->id,
        'verlock' => $source->verlock,
    ]];

    $snapshot = static function () use ($source, $destination): array {
        $ids = [$source->id, $destination->id];
        return [
            Family::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all(),
            FamilyMember::find()->withDeleted()->andWhere(['family_id' => $ids])->orderBy('id')->asArray()->all(),
        ];
    };
    $original = $snapshot();

    $workflows = [
        [$transferUrl, $transferPost, '.family-member-transfer form', [
            'familyMember.update', 'familyMember.create', 'familyMember.view', 'family.index',
        ]],
        [$changeHeadUrl, $changeHeadPost, '.family-change-head form', [
            'family.update', 'family.view', 'familyMember.create', 'familyMember.update', 'resident.index',
        ]],
    ];

    $I->comment('Guests are redirected to the login page, without changing records.');
    foreach ($workflows as [$url]) {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $I->seeElement('input[name="LoginForm[username]"]');
        Assert::assertSame($original, $snapshot());
    }

    $I->comment('All three authorized fixture roles can open both forms without mutation.');
    foreach (['user', 'manager', 'webmaster'] as $username) {
        $identity = User::findOne(['username' => $username]);
        Assert::assertNotNull($identity);
        $I->amLoggedInAs($identity);
        foreach ($workflows as [$url, $post, $form]) {
            $I->amOnPage($url);
            $I->seeResponseCodeIs(200);
            $I->seeElement($form);
            Assert::assertSame($original, $snapshot());
        }
    }

    $identity = User::findOne(['username' => 'user']);
    $I->amLoggedInAs($identity);

    // Functional requests reuse the User component. Reset its cached access
    // decisions after changing RBAC, and verify every required permission.
    $assertPermissions = static function (array $permissions, ?string $missing = null) use ($identity): void {
        Assert::assertSame((int) $identity->id, (int) Yii::$app->user->id);
        Yii::$app->user->setIdentity($identity);
        foreach ($permissions as $permissionName) {
            Assert::assertSame(
                $permissionName !== $missing,
                Yii::$app->user->can($permissionName, [], false),
                'Unexpected effective permission: ' . $permissionName
            );
        }
    };

    $requiredPermissions = array_values(array_unique(array_merge($workflows[0][3], $workflows[1][3])));
    $assertPermissions($requiredPermissions);

    foreach ($workflows as [$url, $post, $form, $permissions]) {
        foreach ($permissions as $name) {
            $I->comment('Reject GET and POST when the user lacks ' . $name);
            $auth = Yii::$app->authManager;
            $role = $auth->getRole(User::ROLE_USER);
            $permission = $auth->getPermission($name);
            Assert::assertNotNull($role);
            Assert::assertNotNull($permission);
            Assert::assertTrue($auth->removeChild($role, $permission));
            $auth->invalidateCache();
            try {
                $assertPermissions($requiredPermissions, $name);
                $I->amOnPage($url);
                $I->seeResponseCodeIs(403);
                Assert::assertSame($original, $snapshot());
                $assertPermissions($requiredPermissions, $name);
                $I->sendAjaxPostRequest($url, $post);
                $I->seeResponseCodeIs(403);
                Assert::assertSame($original, $snapshot());
            } finally {
                $auth = Yii::$app->authManager;
                Assert::assertTrue($auth->addChild($role, $permission));
                $auth->invalidateCache();
                $assertPermissions($requiredPermissions);
            }
            $I->amOnPage($url);
            $I->seeResponseCodeIs(200);
            $I->seeElement($form);
            Assert::assertSame($original, $snapshot());
        }
        foreach (['PUT', 'DELETE'] as $method) {
            $I->sendAjaxRequest($method, $url, $post);
            $I->seeResponseCodeIs(405);
            Assert::assertSame($original, $snapshot());
        }
    }

    $I->comment('A head membership cannot be transferred.');
    $I->amOnPage(Url::to(['/family-member/transfer', 'id' => $headMember->id]));
    $I->seeResponseCodeIs(409);
    Assert::assertSame($original, $snapshot());

    $I->comment('A stale expected head is rejected without mutation.');
    $stale = $changeHeadPost;
    $stale['DynamicModel']['expected_head_id'] = 0;
    $I->sendAjaxPostRequest($changeHeadUrl, $stale);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($original, $snapshot());

    $I->comment('A regular user can transfer an ordinary membership.');
    $I->sendAjaxPostRequest($transferUrl, $transferPost);
    $closed = FamilyMember::find()->byId($movingMember->id)->one();
    Assert::assertSame($today, $closed->end_date);
    Assert::assertSame((int) $source->id, (int) $closed->family_id);
    $current = FamilyMember::find()->byResident($movingResident->id)->current()->all();
    Assert::assertCount(1, $current);
    Assert::assertSame((int) $destination->id, (int) $current[0]->family_id);
    Assert::assertSame($today, $current[0]->start_date);
    Assert::assertSame(2, (int) FamilyMember::find()->byResident($movingResident->id)->count());

    $afterTransfer = $snapshot();
    $I->sendAjaxPostRequest($transferUrl, $transferPost);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($afterTransfer, $snapshot());

    $I->comment('A regular user can change the head and stale submissions cannot repeat it.');
    $I->sendAjaxPostRequest($changeHeadUrl, $changeHeadPost);
    Assert::assertSame((int) $successor->id, (int) Family::find()->byId($source->id)->one()->head_id);
    $heads = FamilyMember::find()->byFamily($source->id)->current()
        ->andWhere(['family_relationship' => FamilyRelationshipHelper::HEAD])->all();
    Assert::assertCount(1, $heads);
    Assert::assertSame((int) $successor->id, (int) $heads[0]->resident_id);
    Assert::assertTrue(FamilyMember::find()->byFamily($source->id)->byResident($formerHead->id)->current()->exists());
    $afterChange = $snapshot();
    $I->sendAjaxPostRequest($changeHeadUrl, $changeHeadPost);
    $I->seeResponseCodeIs(409);
    Assert::assertSame($afterChange, $snapshot());
} finally {
    $migration->down();
}
