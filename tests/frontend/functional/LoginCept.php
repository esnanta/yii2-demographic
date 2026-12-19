<?php

use tests\frontend\_pages\LoginPage;
use tests\frontend\FunctionalTester;

/* @var $scenario Codeception\Scenario */

$I = new FunctionalTester($scenario);
$I->wantTo('ensure login page works');

$loginPage = LoginPage::openBy($I);

$I->amGoingTo('submit login form with no data');
$loginPage->login('', '');
$I->expectTo('see validations errors');
$I->see(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Username or email')]), '.alert.alert-danger');
$I->see(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Password')]), '.alert.alert-danger');

$I->amGoingTo('try to login with wrong credentials');
$I->expectTo('see validations errors');
$loginPage->login('admin', 'wrong');
$I->expectTo('see validations errors');
$I->see(\Yii::t('frontend', 'Incorrect username or password.'), '.alert.alert-danger');

$I->amGoingTo('try to login with correct credentials');
$loginPage->login('webmaster', 'webmaster');
$I->expectTo('see that user is logged');
$I->seeLink(\Yii::t('frontend', 'Logout'));
$I->dontSeeLink(\Yii::t('frontend', 'Login'));
$I->dontSeeLink(\Yii::t('frontend', 'Signup'));
$I->seeElement('.main-header #frontend-backend-link', [
    'href' => Yii::$app->urlManagerBackend->createAbsoluteUrl(['/site/index']),
]);
$I->seeLink(Yii::t('frontend', 'Backend'));
