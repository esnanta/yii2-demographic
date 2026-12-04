<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\DeceasedQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%deceased}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $resident_id
 * @property string $death_date
 * @property string|null $burial_date
 * @property string|null $burial_place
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
 * @property \common\models\Resident|null $resident
 * @property \common\models\User|null $updatedBy
 */
class Deceased extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%deceased}}';
    }

    public function rules(): array
    {
        return [
            [['burial_date', 'burial_place', 'notes'], 'default', 'value' => null],
            [['resident_id', 'death_date'], 'required'],
            [['resident_id'], 'integer'],
            [['death_date', 'burial_date'], 'safe'],
            [['notes'], 'string'],
            [['burial_place'], 'string', 'max' => 200],
            [['resident_id'], 'unique', 'filter' => static fn ($query) => $query->withDeleted()],
            [['resident_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['resident_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'resident_id' => Yii::t('common', 'Resident ID'),
            'death_date' => Yii::t('common', 'Death Date'),
            'burial_date' => Yii::t('common', 'Burial Date'),
            'burial_place' => Yii::t('common', 'Burial Place'),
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

    public static function find(): DeceasedQuery
    {
        return new DeceasedQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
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
