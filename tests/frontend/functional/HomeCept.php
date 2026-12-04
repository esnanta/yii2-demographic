<?php

use tests\frontend\FunctionalTester;

/* @var $scenario Codeception\Scenario */

$I = new FunctionalTester($scenario);
$I->wantTo('ensure that the demographic dashboard works');

$I->amOnPage(Yii::$app->homeUrl);
$I->seeResponseCodeIs(200);
$I->see(Yii::t('frontend', 'Dashboard'), '.site-index h1');
$I->see(
    Yii::t('frontend', 'Demographic data will be displayed here when available.'),
    '.site-index .card-body'
);
$I->seeLink(Yii::t('frontend', 'Dashboard'));
$I->seeLink(Yii::t('frontend', 'Login'));
$I->dontSeeLink(Yii::t('frontend', 'Logout'));

$I->click(Yii::t('frontend', 'Login'), '.main-sidebar');
$I->seeResponseCodeIs(200);
$I->seeElement('input[name="LoginForm[identity]"]');
$I->seeElement('input[name="LoginForm[password]"]');
