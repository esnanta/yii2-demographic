<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\DistrictQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%district}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int $regency_id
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
 * @property \common\models\Family[] $families
 * @property \common\models\Regency|null $regency
 * @property \common\models\User|null $updatedBy
 * @property \common\models\Village[] $villages
 */
class District extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%district}}';
    }

    public function rules(): array
    {
        return [
            [['description'], 'default', 'value' => null],
            [['title', 'regency_id'], 'required'],
            [['description'], 'string'],
            [['regency_id'], 'integer'],
            [['title'], 'string', 'max' => 200],
            [['regency_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Regency::class, 'targetAttribute' => ['regency_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'title' => Yii::t('common', 'Title'),
            'description' => Yii::t('common', 'Description'),
            'regency_id' => Yii::t('common', 'Regency ID'),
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

    public static function find(): DistrictQuery
    {
        return new DistrictQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getFamilies(): ActiveQuery
    {
        return $this->hasMany(\common\models\Family::class, ['district_id' => 'id']);
    }

    public function getRegency(): ActiveQuery
    {
        return $this->hasOne(\common\models\Regency::class, ['id' => 'regency_id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }

    public function getVillages(): ActiveQuery
    {
        return $this->hasMany(\common\models\Village::class, ['district_id' => 'id']);
    }
}
