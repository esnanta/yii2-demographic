<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use common\helpers\SexCodeHelper;
use common\helpers\BloodTypeHelper;
use common\helpers\MaritalStatusHelper;
use common\helpers\LifeStatusHelper;
use common\helpers\FamilyRelationshipHelper;
use Yii;

class DemographicHelperTest extends Unit
{
    public function testStableCodesAndTranslatedLabels()
    {
        $expected = [
            SexCodeHelper::class => [
                'en-US' => [1 => 'Male', 'Female'],
                'id' => [1 => 'Laki-laki', 'Perempuan'],
            ],
            BloodTypeHelper::class => [
                'en-US' => [1 => 'A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'],
                'id' => [1 => 'A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Tidak diketahui'],
            ],
            MaritalStatusHelper::class => [
                'en-US' => [1 => 'Never married', 'Married', 'Divorced', 'Widowed'],
                'id' => [1 => 'Belum kawin', 'Kawin', 'Cerai hidup', 'Cerai mati'],
            ],
            LifeStatusHelper::class => [
                'en-US' => [1 => 'Alive', 'Deceased'],
                'id' => [1 => 'Hidup', 'Meninggal'],
            ],
            FamilyRelationshipHelper::class => [
                'en-US' => [1 => 'Head of family', 'Husband', 'Wife', 'Child', 'Child-in-law', 'Grandchild', 'Parent', 'Parent-in-law', 'Other relative', 'Domestic worker', 'Other'],
                'id' => [1 => 'Kepala keluarga', 'Suami', 'Istri', 'Anak', 'Menantu', 'Cucu', 'Orang tua', 'Mertua', 'Famili lain', 'Pembantu', 'Lainnya'],
            ],
        ];

        $originalLanguage = Yii::$app->language;
        try {
            foreach ($expected as $helper => $translations) {
                foreach ($translations as $language => $labels) {
                    Yii::$app->language = $language;
                    $this->assertSame($labels, $helper::getList());
                    foreach ($labels as $code => $label) {
                        $this->assertSame($label, $helper::getLabel($code));
                    }
                    $this->assertNull($helper::getLabel(0));
                    $this->assertNull($helper::getLabel(999));
                }
            }
        } finally {
            Yii::$app->language = $originalLanguage;
        }
    }
}
