<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\DisabilityQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%disability}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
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
 * @property \common\models\ResidentDisability[] $residentDisabilities
 * @property \common\models\Resident[] $residents
 * @property \common\models\User|null $updatedBy
 */
class Disability extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%disability}}';
    }

    public function rules(): array
    {
        return [
            [['description'], 'default', 'value' => null],
            [['title'], 'required'],
            [['description'], 'string'],
            [['title'], 'string', 'max' => 200],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'title' => Yii::t('common', 'Title'),
            'description' => Yii::t('common', 'Description'),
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

    public static function find(): DisabilityQuery
    {
        return new DisabilityQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getResidentDisabilities(): ActiveQuery
    {
        return $this->hasMany(\common\models\ResidentDisability::class, ['disability_id' => 'id']);
    }

    public function getResidents(): ActiveQuery
    {
        return $this->hasMany(\common\models\Resident::class, ['id' => 'resident_id'])->viaTable('{{%resident_disability}}', ['disability_id' => 'id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
