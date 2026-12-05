<?php

use common\models\Resident;
use common\models\Family;
use common\models\Province;
use common\models\Regency;
use common\models\District;
use common\models\Village;
use common\models\User;
use PHPUnit\Framework\Assert;
use tests\backend\FunctionalTester;
use yii\helpers\Url;

$I = new FunctionalTester($scenario);
$I->wantTo('enforce reference lookup access, input boundaries and geographic isolation');
require_once Yii::getAlias('@common/migrations/project/rbac/m261201_110000_init_demographic_permissions.php');
$migration = new m261201_110000_init_demographic_permissions();
$migration->up();
try {
    $save = static function ($model) {
        Assert::assertTrue($model->save(), json_encode($model->getErrors()));
        return $model;
    };
    $nik = '000' . random_int(100000000, 999999999) . '0001';
    $resident = $save(new Resident(['resident_name' => 'Synthetic lookup', 'identity_number' => $nik]));
    $family = $save(new Family());
    $chains = [];
    foreach (['A', 'B'] as $suffix) {
        $province = $save(new Province(['title' => 'Lookup province ' . $suffix]));
        $regency = $save(new Regency(['title' => 'Lookup regency ' . $suffix, 'province_id' => $province->id]));
        $district = $save(new District(['title' => 'Lookup district ' . $suffix, 'regency_id' => $regency->id]));
        $village = $save(new Village(['title' => 'Lookup village ' . $suffix, 'district_id' => $district->id]));
        $chains[] = [$province, $regency, $district, $village];
    }
    $lookups = [
        ['resident', $nik, $resident->id, $resident->resident_name . ' (' . $nik . ')'],
        ['family', '#' . $family->id, $family->id, '#' . $family->id],
    ];
    foreach ($lookups as [$module, $term]) {
        $I->amOnPage(Url::to(['/' . $module . '/reference-search', 'q' => $term]));
        $I->seeElement('input[name="LoginForm[username]"]');
    }
    $identity = User::findOne(['username' => 'user']);
    Assert::assertNotNull($identity);
    $I->amLoggedInAs($identity);

    $deny = static function (string $name, callable $request) use ($identity): void {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole(User::ROLE_USER);
        $permission = $auth->getPermission($name);
        Assert::assertTrue($auth->removeChild($role, $permission));
        $auth->invalidateCache();
        try {
            Yii::$app->user->setIdentity($identity);
            Assert::assertFalse(Yii::$app->user->can($name, [], false));
            $request();
        } finally {
            $auth = Yii::$app->authManager;
            Assert::assertTrue($auth->addChild($role, $permission));
            $auth->invalidateCache();
            Yii::$app->user->setIdentity($identity);
        }
    };
    $json = static function () use ($I): array {
        $I->seeResponseCodeIs(200);
        Assert::assertStringContainsString('no-store', (string) Yii::$app->response->headers->get('Cache-Control'));
        return json_decode($I->grabPageSource(), true, 512, JSON_THROW_ON_ERROR);
    };
    foreach ($lookups as [$module, $term, $id, $label]) {
        $route = '/' . $module . '/reference-search';
        $url = Url::to([$route, 'q' => $term]);
        $I->sendAjaxGetRequest($url);
        Assert::assertSame(['results' => [['id' => (string) $id, 'text' => $label]], 'pagination' => ['more' => false]], $json());
        foreach ([['q' => ['bad']], ['page' => 0], ['page' => 1001], ['page' => ['bad']], ['q' => str_repeat('x', 101)]] as $invalid) {
            $I->sendAjaxGetRequest(Url::to(array_merge([$route], $invalid)));
            $I->seeResponseCodeIs(400);
        }
        $I->sendAjaxPostRequest($url);
        $I->seeResponseCodeIs(405);
        $deny($module . '.index', static function () use ($I, $url): void {
            $I->sendAjaxGetRequest($url);
            $I->seeResponseCodeIs(403);
        });
    }

    foreach (['regency', 'district', 'village'] as $index => $module) {
        $parentModule = ['province', 'regency', 'district'][$index];
        $parent = $chains[0][$index];
        $child = $chains[0][$index + 1];
        $url = Url::to(['/' . $module . '/reference-options']);
        $payload = ['depdrop_parents' => [(string) $parent->id]];
        $I->sendAjaxPostRequest($url, $payload);
        Assert::assertSame(['output' => [['id' => (string) $child->id, 'name' => $child->title]], 'selected' => ''], $json());
        $I->sendAjaxPostRequest($url, ['depdrop_parents' => ['']]);
        Assert::assertSame(['output' => [], 'selected' => ''], $json());
        foreach ([[], ['depdrop_parents' => 'bad'], ['depdrop_parents' => [-1]], ['depdrop_parents' => [1, 2]]] as $invalid) {
            $I->sendAjaxPostRequest($url, $invalid);
            $I->seeResponseCodeIs(400);
        }
        $I->sendAjaxGetRequest($url);
        $I->seeResponseCodeIs(405);
        foreach ([$module, $parentModule] as $required) {
            $deny($required . '.index', static function () use ($I, $url, $payload): void {
                $I->sendAjaxPostRequest($url, $payload);
                $I->seeResponseCodeIs(403);
            });
        }
    }

    // Enable real CSRF validation for the geographic endpoints only.
    $app = Yii::$app;
    $enableCsrf = static function () use ($app): void {
        $app->request->enableCsrfValidation = true;
    };
    $app->on(\yii\web\Application::EVENT_BEFORE_REQUEST, $enableCsrf);
    try {
        // Obtain the token from a normal HTML GET before sending AJAX requests.
        // A previous JSON request must not determine the token source.
        $I->amOnPage(Url::to(['/family/index']));
        $I->seeResponseCodeIs(200);
        Assert::assertTrue(Yii::$app->request->enableCsrfValidation);
        $crawler = new \Symfony\Component\DomCrawler\Crawler($I->grabPageSource());
        $paramTag = $crawler->filter('meta[name="csrf-param"]');
        $tokenTag = $crawler->filter('meta[name="csrf-token"]');
        Assert::assertCount(1, $paramTag, 'Expected CSRF parameter in backend layout');
        Assert::assertCount(1, $tokenTag, 'Expected CSRF token in backend layout');
        $param = $paramTag->attr('content');
        $token = $tokenTag->attr('content');
        Assert::assertSame(Yii::$app->request->csrfParam, $param);
        Assert::assertNotEmpty($token);
        foreach (['regency', 'district', 'village'] as $index => $module) {
            $parent = $chains[0][$index];
            $child = $chains[0][$index + 1];
            $url = Url::to(['/' . $module . '/reference-options']);
            $payload = ['depdrop_parents' => [(string) $parent->id]];
            foreach ([$payload, $payload + [$param => 'invalid-csrf-token']] as $invalid) {
                $I->sendAjaxPostRequest($url, $invalid);
                $I->seeResponseCodeIs(400);
                Assert::assertTrue(Yii::$app->request->enableCsrfValidation);
            }
            $I->sendAjaxPostRequest($url, $payload + [$param => $token]);
            Assert::assertSame(['output' => [['id' => (string) $child->id, 'name' => $child->title]], 'selected' => ''], $json());
            Assert::assertTrue(Yii::$app->request->enableCsrfValidation);
        }
    } finally {
        $app->off(\yii\web\Application::EVENT_BEFORE_REQUEST, $enableCsrf);
        $app->request->enableCsrfValidation = false;
    }
} finally {
    $migration->down();
}
