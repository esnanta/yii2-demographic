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

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('protect family membership history against forged ordinary update requests');

// Starter-kit fixtures omit project permissions; the functional suite
// rolls back the synthetic records and permission changes after this test.
require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();

try {
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    foreach (['familyMember.update', 'familyMember.view', 'family.update', 'family.view'] as $permission) {
        Assert::assertTrue(Yii::$app->user->can($permission, [], false), $permission);
    }

    $save = static function (ActiveRecord $record): void {
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
    };
    $head = new Resident(['resident_name' => 'History head']);
    $resident = new Resident(['resident_name' => 'History member']);
    $replacement = new Resident(['resident_name' => 'History replacement']);
    foreach ([$head, $resident, $replacement] as $person) {
        $save($person);
    }
    $source = new Family(['head_id' => $head->id, 'notes' => 'Original family notes']);
    $destination = new Family();
    $save($source);
    $save($destination);

    $start = date('Y-m-d', strtotime('-20 days'));
    $transferDate = date('Y-m-d', strtotime('-10 days'));
    $today = date('Y-m-d');
    $historical = new FamilyMember([
        'family_id' => $source->id,
        'resident_id' => $resident->id,
        'family_relationship' => FamilyRelationshipHelper::CHILD,
        'start_date' => $start,
        'notes' => 'Original membership notes',
    ]);
    $save($historical);
    Assert::assertTrue($historical->transferTo(
        (int) $destination->id,
        $transferDate,
        FamilyRelationshipHelper::OTHER
    ), json_encode($historical->getErrors()));
    $current = FamilyMember::find()->byResident($resident->id)->current()->one();
    Assert::assertNotNull($current);
    Assert::assertTrue($historical->refresh());
    Assert::assertSame($transferDate, $historical->end_date);
    Assert::assertSame((int) $destination->id, (int) $current->family_id);

    $snapshot = static function () use ($source, $destination): array {
        $ids = [$source->id, $destination->id];
        return [
            Family::find()->withDeleted()->andWhere(['id' => $ids])->orderBy('id')->asArray()->all(),
            FamilyMember::find()->withDeleted()->andWhere(['family_id' => $ids])->orderBy('id')->asArray()->all(),
        ];
    };
    $original = $snapshot();
    $memberUrl = Url::to(['/family-member/update', 'id' => $current->id]);
    $historyUrl = Url::to(['/family-member/update', 'id' => $historical->id]);
    $familyUrl = Url::to(['/family/update', 'id' => $source->id]);

    $protected = ['family_id', 'resident_id', 'family_relationship', 'start_date', 'end_date'];
    foreach ([$memberUrl, $historyUrl] as $url) {
        $I->amOnPage($url);
        $I->seeResponseCodeIs(200);
        $I->seeElement('.family-member-form textarea[name="FamilyMember[notes]"]');
        foreach ($protected as $attribute) {
            $I->dontSeeElement('.family-member-form [name="FamilyMember[' . $attribute . ']"]');
        }
        Assert::assertSame($original, $snapshot());
    }

    // AJAX requests do not replace InnerBrowser's navigation crawler.
    // Inspect the latest response body, not the previous GET page.
    $assertResponseError = static function (string $form, string $message) use ($I): void {
        $response = new Crawler($I->grabPageSource());
        $errors = $response->filter($form . ' .alert.alert-danger li')->each(
            static fn (Crawler $node): string => $node->text()
        );
        Assert::assertContains(Yii::t('common', $message), $errors);
    };

    $rejectMember = static function (string $url, array $data) use ($I, $snapshot, $original, $assertResponseError, $historyUrl, $historical, $current): void {
        $data['verlock'] = $url === $historyUrl ? $historical->verlock : $current->verlock;
        $I->sendAjaxPostRequest($url, ['FamilyMember' => $data]);
        $I->seeResponseCodeIs(200);
        Assert::assertSame($original, $snapshot(), 'Rejected membership update changed persisted data.');
        $assertResponseError(
            '.family-member-form',
            'Membership history cannot be changed through ordinary updates.'
        );
    };

    $I->comment('Reject each forged identity, relationship and period change on an open membership.');
    foreach ([
        'family_id' => $source->id,
        'resident_id' => $replacement->id,
        'family_relationship' => FamilyRelationshipHelper::CHILD,
        'start_date' => $start,
        'end_date' => $today,
    ] as $attribute => $value) {
        $rejectMember($memberUrl, [$attribute => $value]);
    }
    $rejectMember($memberUrl, ['family_relationship' => FamilyRelationshipHelper::HEAD]);
    $rejectMember($memberUrl, ['start_date' => $start, 'notes' => 'Forged mixed update']);

    $I->comment('Reject historical period reopening and rewriting, including mixed notes.');
    $rejectMember($historyUrl, ['end_date' => '']);
    $rejectMember($historyUrl, ['end_date' => $today]);
    $rejectMember($historyUrl, ['start_date' => date('Y-m-d', strtotime('-30 days')), 'notes' => 'Forged historical notes']);

    $I->comment('Ordinary family update cannot replace or clear the head.');
    $I->amOnPage($familyUrl);
    $I->seeResponseCodeIs(200);
    $I->seeElement('.family-form');
    $I->dontSeeElement('.family-form [name="Family[head_id]"]');
    foreach ([$replacement->id, ''] as $headId) {
        $I->sendAjaxPostRequest($familyUrl, ['Family' => [
            'verlock' => $source->verlock,
            'head_id' => $headId,
            'notes' => 'Forged family notes',
        ]]);
        $I->seeResponseCodeIs(200);
        Assert::assertSame($original, $snapshot());
        $assertResponseError(
            '.family-form',
            'Use the change head action to replace the family head.'
        );
    }

    $I->comment('Notes remain editable, but internal fields cannot be mass assigned.');
    foreach ([[$current, $memberUrl], [$historical, $historyUrl]] as [$membership, $url]) {
        Assert::assertTrue($membership->refresh());
        $before = $membership->getAttributes();
        $notes = 'Updated notes for membership ' . $membership->id;
        $I->sendAjaxPostRequest($url, ['FamilyMember' => [
            'verlock' => $membership->verlock,
            'notes' => $notes,
            'is_deleted' => 1,
            'created_by' => 999999,
            'updated_by' => 999999,
        ]]);
        Assert::assertTrue($membership->refresh());
        Assert::assertSame($notes, $membership->notes);
        Assert::assertSame((int) $identity->id, (int) $membership->updated_by);
        $after = $membership->getAttributes();
        Assert::assertSame((int) $before['verlock'] + 1, (int) $after['verlock']);
        foreach (['notes', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
            unset($before[$attribute], $after[$attribute]);
        }
        Assert::assertSame($before, $after);
    }

    $I->comment('Ordinary family notes remain editable without changing head or membership history.');
    $before = $snapshot();
    $I->sendAjaxPostRequest($familyUrl, ['Family' => ['verlock' => $source->verlock, 'notes' => 'Updated family notes']]);
    Assert::assertTrue($source->refresh());
    Assert::assertSame('Updated family notes', $source->notes);
    Assert::assertSame((int) $head->id, (int) $source->head_id);
    $after = $snapshot();
    Assert::assertSame($before[1], $after[1]);
    foreach ([$before[0], $after[0]] as $rows) {
        Assert::assertCount(2, $rows);
    }
    foreach ($before[0] as $index => $row) {
        $updated = $after[0][$index];
        if ((int) $row['id'] === (int) $source->id) {
            Assert::assertSame((int) $row['verlock'] + 1, (int) $updated['verlock']);
            foreach (['notes', 'updated_at', 'updated_by', 'verlock'] as $attribute) {
                unset($row[$attribute], $updated[$attribute]);
            }
        }
        Assert::assertSame($row, $updated);
    }
} finally {
    $migration->down();
}
