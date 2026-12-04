<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\ResidentDisabilityQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%resident_disability}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $resident_id
 * @property int $disability_id
 * @property string|null $notes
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
 * @property \common\models\Disability|null $disability
 * @property \common\models\Resident|null $resident
 * @property \common\models\User|null $updatedBy
 */
class ResidentDisability extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%resident_disability}}';
    }

    public function rules(): array
    {
        return [
            [['notes'], 'default', 'value' => null],
            [['resident_id', 'disability_id'], 'required'],
            [['resident_id', 'disability_id'], 'integer'],
            [['notes'], 'string'],
            [['resident_id', 'disability_id'], 'unique', 'targetAttribute' => ['resident_id', 'disability_id'], 'filter' => static fn ($query) => $query->withDeleted()],
            [['disability_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Disability::class, 'targetAttribute' => ['disability_id' => 'id']],
            [['resident_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['resident_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'resident_id' => Yii::t('common', 'Resident ID'),
            'disability_id' => Yii::t('common', 'Disability ID'),
            'notes' => Yii::t('common', 'Notes'),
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

    public static function find(): ResidentDisabilityQuery
    {
        return new ResidentDisabilityQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getDisability(): ActiveQuery
    {
        return $this->hasOne(\common\models\Disability::class, ['id' => 'disability_id']);
    }

    public function getResident(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'resident_id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
