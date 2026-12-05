<?php

namespace tests\backend\functional;

use common\models\UserProfile;
use tests\backend\FunctionalTester;
use tests\backend\_pages\LoginPage;

class ProfileCest
{
    public function guestCannotOpenProfile(FunctionalTester $I): void
    {
        $I->amOnRoute('user-profile/index');
        $I->seeInCurrentUrl('sign-in/login');
    }

    public function profileUsesActiveIdentity(FunctionalTester $I): void
    {
        LoginPage::openBy($I)->login('webmaster', 'webmaster');
        $other = UserProfile::findOne(2)->getAttributes();
        $I->amOnRoute('user-profile/index', ['id' => 2, 'user_id' => 2]);
        $I->seeResponseCodeIs(200);
        $I->seeLink('Profile');
        $I->submitForm('#profile-form', [
            'UserProfile[firstname]' => 'ProfileTest',
            'UserProfile[lastname]' => 'Owner',
            'UserProfile[locale]' => 'en-US',
            'UserProfile[gender]' => UserProfile::GENDER_MALE,
            'UserProfile[user_id]' => 2,
            'UserProfile[avatar_path]' => 'forged.png',
            'UserProfile[avatar_base_url]' => 'https://example.invalid',
        ]);
        $own = UserProfile::findOne(1);
        \PHPUnit\Framework\Assert::assertSame('ProfileTest', $own->firstname);
        \PHPUnit\Framework\Assert::assertSame('Owner', $own->lastname);
        \PHPUnit\Framework\Assert::assertNotSame('forged.png', $own->avatar_path);
        \PHPUnit\Framework\Assert::assertSame($other, UserProfile::findOne(2)->getAttributes());
        $I->see('ProfileTest Owner');
    }
}
