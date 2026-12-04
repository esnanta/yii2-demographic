<?php

namespace backend\models;

use Yii;
use yii\base\Model;

class MarriageDivorceForm extends Model
{
    public $divorce_date;

    public function rules(): array
    {
        return [
            ['divorce_date', 'required'],
            ['divorce_date', 'string'],
            ['divorce_date', 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
        ];
    }

    public function afterValidate()
    {
        parent::afterValidate();

        // Keep validation errors, but never render non-string values in the date input.
        if ($this->divorce_date !== null && !is_string($this->divorce_date)) {
            $this->divorce_date = null;
        }
    }

    public function attributeLabels(): array
    {
        return ['divorce_date' => Yii::t('common', 'Divorce Date')];
    }
}
