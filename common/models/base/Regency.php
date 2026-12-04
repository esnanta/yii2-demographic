<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\RegencyQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%regency}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int $province_id
 * @property string $created_at
 * @property int|null $created_by
 * @property string|null $updated_at
 * @property int|null $updated_by
 * @property int $is_deleted
 * @property string|null $deleted_at
 * @property int|null $deleted_by
 * @property int $verlock
 * @property string $uuid
 * @property \common\models\User|null $createdBy
 * @property \common\models\User|null $deletedBy
 * @property \common\models\District[] $districts
 * @property \common\models\Family[] $families
 * @property \common\models\Province|null $province
 * @property \common\models\User|null $updatedBy
 */
class Regency extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%regency}}';
    }

    public function rules(): array
    {
        return [
            [['description'], 'default', 'value' => null],
            [['title', 'province_id'], 'required'],
            [['description'], 'string'],
            [['province_id'], 'integer'],
            [['title'], 'string', 'max' => 200],
            [['province_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Province::class, 'targetAttribute' => ['province_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'title' => Yii::t('common', 'Title'),
            'description' => Yii::t('common', 'Description'),
            'province_id' => Yii::t('common', 'Province ID'),
            'created_at' => Yii::t('common', 'Created At'),
            'created_by' => Yii::t('common', 'Created By'),
            'updated_at' => Yii::t('common', 'Updated At'),
            'updated_by' => Yii::t('common', 'Updated By'),
            'is_deleted' => Yii::t('common', 'Is Deleted'),
            'deleted_at' => Yii::t('common', 'Deleted At'),
            'deleted_by' => Yii::t('common', 'Deleted By'),
            'verlock' => Yii::t('common', 'Verlock'),
            'uuid' => Yii::t('common', 'Uuid'),
        ];
    }

    public static function find(): RegencyQuery
    {
        return new RegencyQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getDistricts(): ActiveQuery
    {
        return $this->hasMany(\common\models\District::class, ['regency_id' => 'id']);
    }

    public function getFamilies(): ActiveQuery
    {
        return $this->hasMany(\common\models\Family::class, ['regency_id' => 'id']);
    }

    public function getProvince(): ActiveQuery
    {
        return $this->hasOne(\common\models\Province::class, ['id' => 'province_id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
