<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\FamilyMemberQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%family_member}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $family_id
 * @property int $resident_id
 * @property int|null $family_relationship
 * @property string|null $start_date
 * @property string|null $end_date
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
 * @property \common\models\Family|null $family
 * @property \common\models\Resident|null $resident
 * @property \common\models\User|null $updatedBy
 */
class FamilyMember extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%family_member}}';
    }

    public function rules(): array
    {
        return [
            [['family_relationship', 'start_date', 'end_date', 'notes'], 'default', 'value' => null],
            [['family_id', 'resident_id'], 'required'],
            [['family_id', 'resident_id', 'family_relationship'], 'integer'],
            [['start_date', 'end_date'], 'safe'],
            [['notes'], 'string'],
            [['family_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Family::class, 'targetAttribute' => ['family_id' => 'id']],
            [['resident_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['resident_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'family_id' => Yii::t('common', 'Family ID'),
            'resident_id' => Yii::t('common', 'Resident ID'),
            'family_relationship' => Yii::t('common', 'Family Relationship'),
            'start_date' => Yii::t('common', 'Start Date'),
            'end_date' => Yii::t('common', 'End Date'),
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

    public static function find(): FamilyMemberQuery
    {
        return new FamilyMemberQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getFamily(): ActiveQuery
    {
        return $this->hasOne(\common\models\Family::class, ['id' => 'family_id']);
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
