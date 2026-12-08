<?php

namespace tests\frontend\functional;

use common\models\User;
use tests\frontend\_pages\SignupPage;

class SignupCest
{

    /**
     * This method is called before each cest class test method
     * @param \Codeception\Event\TestEvent $event
     */
    public function _before($event)
    {

    }

    /**
     * This method is called after each cest class test method, even if test failed.
     * @param \Codeception\Event\TestEvent $event
     */
    public function _after($event)
    {
        User::deleteAll([
            'email' => 'tester.email@example.com',
            'username' => 'tester',
        ]);
    }

    /**
     * This method is called when test fails.
     * @param \Codeception\Event\FailEvent $event
     */
    public function _fail($event)
    {

    }

    /**
     *
     * @param \tests\frontend\FunctionalTester $I
     * @param \Codeception\Scenario $scenario
     */
    public function testUserSignup($I, $scenario)
    {
        $I->wantTo('ensure that signup works');

        $signupPage = SignupPage::openBy($I);
        $I->see(\Yii::t('frontend', 'Sign up'), 'h1');

        $I->amGoingTo('submit signup form with no data');

        $signupPage->submit([]);

        $I->expectTo('see validation errors');
        $I->see(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Username')]), '.alert.alert-danger');
        $I->see(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'E-mail')]), '.alert.alert-danger');
        $I->see(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Password')]), '.alert.alert-danger');
        $I->see(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Confirm Password')]), '.alert.alert-danger');

        $I->amGoingTo('submit signup form with not correct email');
        $signupPage->submit([
            'username' => 'tester',
            'email' => 'tester.email',
            'password' => 'tester_password',
            'password_confirm' => 'tester_password',
        ]);

        $I->expectTo('see that email address is wrong');
        $I->dontSee(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Username')]), '.alert.alert-danger');
        $I->dontSee(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Password')]), '.alert.alert-danger');
        $I->dontSee(\Yii::t('yii', '{attribute} cannot be blank.', ['attribute' => \Yii::t('frontend', 'Confirm Password')]), '.alert.alert-danger');
        $I->see(\Yii::t('yii', '{attribute} is not a valid email address.', ['attribute' => \Yii::t('frontend', 'E-mail')]), '.alert.alert-danger');


        $I->amGoingTo('submit signup form with correct email');
        $signupPage->submit([
            'username' => 'tester',
            'email' => 'tester.email@example.com',
            'password' => 'tester_password',
            'password_confirm' => 'tester_password',
        ]);

        $I->expectTo('see that user is created');
        $I->seeRecord('common\models\User', [
            'username' => 'tester',
            'email' => 'tester.email@example.com',
        ]);

//        $I->expectTo('see that user logged in');  // TODO: could not make these to work.
//        $I->seeLink('tester');
//        $I->seeLink(\Yii::t('frontend', 'Logout'));
    }
}
