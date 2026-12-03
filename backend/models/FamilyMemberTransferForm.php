<?php

namespace backend\models;

use common\helpers\FamilyRelationshipHelper;
use Yii;
use yii\base\Model;

class FamilyMemberTransferForm extends Model
{
    public $family_id;
    public $transfer_date;
    public $family_relationship;

    public function rules(): array
    {
        return [
            [['family_id', 'transfer_date'], 'required'],
            ['family_id', 'integer', 'min' => 1],
            ['transfer_date', 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['family_relationship', 'in', 'range' => array_keys(self::relationshipOptions())],
        ];
    }

    public static function relationshipOptions(): array
    {
        $options = FamilyRelationshipHelper::getList();
        unset($options[FamilyRelationshipHelper::HEAD]);
        return $options;
    }

    public function attributeLabels(): array
    {
        return [
            'family_id' => Yii::t('common', 'Destination family'),
            'transfer_date' => Yii::t('common', 'Transfer date'),
            'family_relationship' => Yii::t('common', 'Family Relationship'),
        ];
    }
}
