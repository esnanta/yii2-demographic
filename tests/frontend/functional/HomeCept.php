<?php

use tests\frontend\FunctionalTester;

/* @var $scenario Codeception\Scenario */

$I = new FunctionalTester($scenario);
$I->wantTo('ensure that the demographic dashboard works');

$I->amOnPage(Yii::$app->homeUrl);
$I->seeResponseCodeIs(200);
$I->see(Yii::t('frontend', 'Dashboard'), '.site-index h1');
foreach (['population', 'families', 'male', 'female', 'marriages', 'divorces', 'deaths', 'averageFamilySize'] as $key) {
    $I->seeElement('#dashboard-' . $key . ' .info-box-number');
}
$I->dontSeeElement('.site-index form');
$I->seeLink(Yii::t('frontend', 'Dashboard'));
$I->seeLink(Yii::t('frontend', 'Login'));
$I->dontSeeLink(Yii::t('frontend', 'Logout'));
$I->dontSeeElement('#frontend-backend-link');

foreach (['Population', 'Socioeconomic', 'Dashboard'] as $label) {
    $I->click(Yii::t('frontend', $label), '.main-sidebar');
    $I->seeResponseCodeIs(200);
    $I->see(Yii::t('frontend', $label), 'main h1');
    $I->see(Yii::t('frontend', $label), '.nav-sidebar .nav-link.active');
    $I->see(Yii::t('frontend', 'Login'), '.nav-sidebar > li:last-child');
    $I->dontSeeElement('.nav-sidebar .nav-treeview');
    $I->dontSeeElement('main form');
    $I->dontSeeElement('#frontend-backend-link');
}

$I->click(Yii::t('frontend', 'Login'), '.main-sidebar');
$I->seeResponseCodeIs(200);
$I->seeElement('input[name="LoginForm[identity]"]');
$I->seeElement('input[name="LoginForm[password]"]');
