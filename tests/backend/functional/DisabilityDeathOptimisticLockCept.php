<?php

use backend\models\search\DeceasedSearch;
use backend\models\search\ResidentDisabilitySearch;
use common\helpers\LifeStatusHelper;
use common\models\Deceased;
use common\models\Disability;
use common\models\Resident;
use common\models\ResidentDisability;
use common\models\User;
use PHPUnit\Framework\Assert;
use Symfony\Component\DomCrawler\Crawler;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

/** @var Codeception\Scenario $scenario */
$I = new FunctionalTester($scenario);
$I->wantTo('protect disability and death corrections across deletion and restoration');

require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();

try {
    $migration->up();
    $identity = User::findOne(['username' => 'manager']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);
    $resident = new Resident(['resident_name' => 'Versioned disability resident']);
    $person = new Resident(['resident_name' => 'Versioned death resident', 'birth_date' => '1950-01-01']);
    $disability = new Disability(['title' => 'Versioned disability reference']);
    foreach ([$resident, $person, $disability] as $model) {
        Assert::assertTrue($model->save(), json_encode($model->getErrors()));
    }

    $pair = ['resident_id' => $resident->id, 'disability_id' => $disability->id];
    $death = ['resident_id' => $person->id, 'issued_date' => '2020-01-01', 'death_date' => '2020-01-01'];
    foreach ([
        [ResidentDisability::class, 'resident-disability', $pair, new ResidentDisabilitySearch(), $resident],
        [Deceased::class, 'deceased', $death, new DeceasedSearch(), $person],
    ] as [$class, $module, $attributes, $search, $affected]) {
        $record = new $class($attributes + ['notes' => 'Original notes']);
        Assert::assertTrue($record->save(), json_encode($record->getErrors()));
        $name = $record->formName();
        $create = Url::to(['/' . $module . '/create']);
        $update = Url::to(['/' . $module . '/update', 'id' => $record->id]);
        $delete = Url::to(['/' . $module . '/delete', 'id' => $record->id]);
        $snapshot = static fn (): array => [
            $class::find()->withDeleted()->byId($record->id)->asArray()->one(),
            Resident::find()->withDeleted()->byId($affected->id)->asArray()->one(),
        ];
        $I->amOnPage($create);
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('input[name="' . $name . '[verlock]"]');
        $I->amOnPage($update);
        $I->seeResponseCodeIs(200);
        $page = new Crawler($I->grabPageSource());
        $input = $page->filter('input[type="hidden"][name="' . $name . '[verlock]"]');
        Assert::assertCount(1, $input);
        $expected = (int) $input->attr('value');
        Assert::assertSame(0, $expected);
        $before = $snapshot();
        if ($class === Deceased::class) {
            Assert::assertCount(0, $page->filter('[name="Deceased[resident_id]"]'));
            $otherBefore = Resident::findOne($resident->id)->getAttributes();
            foreach ([$resident->id, null, ['invalid']] as $forgedId) {
                $I->sendAjaxPostRequest($update, [$name => [
                    'verlock' => $expected, 'resident_id' => $forgedId, 'notes' => 'Forged identity',
                ]]);
                $I->seeResponseCodeIs(200);
                Assert::assertSame($before, $snapshot());
                Assert::assertSame($otherBefore, Resident::findOne($resident->id)->getAttributes());
                $response = new Crawler($I->grabPageSource());
                Assert::assertCount(0, $response->filter('[name="Deceased[resident_id]"]'));
                Assert::assertStringContainsString(
                    Yii::t('common', 'The resident of a recorded death cannot be changed.'),
                    $response->filter('.alert-danger')->text()
                );
            }
        }
        $I->sendAjaxPostRequest($update, [$name => ['notes' => 'Missing version']]);
        $I->seeResponseCodeIs(400);
        Assert::assertSame($before, $snapshot());

        $I->sendAjaxPostRequest($update, [$name => ['verlock' => $expected, 'notes' => 'Corrected notes']]);
        $I->seeResponseCodeIs(302);
        $after = $snapshot();
        Assert::assertSame($expected + 1, (int) $after[0]['verlock']);
        Assert::assertSame('Corrected notes', $after[0]['notes']);
        Assert::assertSame($before[1], $after[1]);
        $I->sendAjaxPostRequest($update, [$name => ['verlock' => $expected, 'notes' => 'Stale notes']]);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($after, $snapshot());
        $I->sendAjaxPostRequest($delete, ['verlock' => $expected]);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($after, $snapshot());

        foreach ([
            Url::to(['/' . $module . '/view', 'id' => $record->id]),
            Url::to(['/' . $module . '/index', $search->formName() => ['resident_id' => $affected->id]]),
        ] as $url) {
            $I->amOnPage($url);
            $I->seeResponseCodeIs(200);
            $page = new Crawler($I->grabPageSource());
            $links = $page->filter('a[data-method="post"][data-params]')->reduce(
                static fn (Crawler $node): bool => $node->attr('href') === $delete
            );
            Assert::assertCount(1, $links);
            Assert::assertSame($expected + 1, (int) json_decode($links->attr('data-params'), true)['verlock']);
        }

        $I->sendAjaxPostRequest($delete, ['verlock' => $expected + 1]);
        $I->seeResponseCodeIs(302);
        $deleted = $snapshot();
        Assert::assertSame(1, (int) $deleted[0]['is_deleted']);
        Assert::assertSame($expected + 2, (int) $deleted[0]['verlock']);
        if ($class === Deceased::class) {
            Assert::assertSame(LifeStatusHelper::ALIVE, (int) $deleted[1]['life_status']);
            Assert::assertSame((int) $after[1]['verlock'] + 1, (int) $deleted[1]['verlock']);
        } else {
            Assert::assertSame($after[1], $deleted[1]);
        }

        // Existing create workflow restores the original row, not submitted corrections.
        $I->sendAjaxPostRequest($create, [$name => $attributes + ['notes' => 'Discard submitted restore notes']]);
        $I->seeResponseCodeIs(302);
        $restored = $snapshot();
        Assert::assertSame(0, (int) $restored[0]['is_deleted']);
        Assert::assertSame($expected + 3, (int) $restored[0]['verlock']);
        Assert::assertSame($after[0]['uuid'], $restored[0]['uuid']);
        Assert::assertSame('Corrected notes', $restored[0]['notes']);
        foreach ($attributes as $attribute => $value) {
            Assert::assertSame((string) $value, (string) $restored[0][$attribute]);
        }
        Assert::assertSame(1, (int) $class::find()->withDeleted()->byResident((int) $affected->id)->count());
        if ($class === Deceased::class) {
            Assert::assertSame(LifeStatusHelper::DECEASED, (int) $restored[1]['life_status']);
            Assert::assertSame((int) $deleted[1]['verlock'] + 1, (int) $restored[1]['verlock']);
        } else {
            Assert::assertSame($deleted[1], $restored[1]);
        }
        // A form from before delete/restore must not become valid again.
        $I->sendAjaxPostRequest($update, [$name => ['verlock' => $expected + 1, 'notes' => 'Pre-delete form']]);
        $I->seeResponseCodeIs(409);
        Assert::assertSame($restored, $snapshot());
        $provider = $search->search([$search->formName() => ['verlock' => 99]]);
        Assert::assertNotContains('verlock', $search->safeAttributes());
        Assert::assertArrayNotHasKey('verlock', $provider->sort->attributes);
    }
} finally {
    $migration->down();
}
