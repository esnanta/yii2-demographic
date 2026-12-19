<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\ResidentMoveInDetailQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%resident_move_in_detail}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $resident_move_in_id
 * @property string $identity_number
 * @property string $resident_name
 * @property int|null $family_relationship
 * @property string|null $ktp_valid_until
 * @property int $is_new_resident
 * @property int|null $family_member_id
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
 * @property \common\models\FamilyMember|null $familyMember
 * @property \common\models\ResidentMoveIn|null $residentMoveIn
 * @property \common\models\User|null $updatedBy
 */
class ResidentMoveInDetail extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%resident_move_in_detail}}';
    }

    public function rules(): array
    {
        return [
            [['is_new_resident'], 'default', 'value' => 0],
            [['family_relationship', 'ktp_valid_until', 'family_member_id', 'notes'], 'default', 'value' => null],
            [['resident_move_in_id', 'identity_number', 'resident_name'], 'required'],
            [['resident_move_in_id', 'family_relationship', 'is_new_resident', 'family_member_id'], 'integer'],
            [['notes'], 'string'],
            [['identity_number'], 'string', 'max' => 16],
            [['resident_name'], 'string', 'max' => 200],
            [['ktp_valid_until'], 'string', 'max' => 50],
            [['resident_move_in_id', 'identity_number'], 'unique', 'targetAttribute' => ['resident_move_in_id', 'identity_number'], 'filter' => static fn (\yii\db\ActiveQuery $query) => $query->withDeleted()],
            [['family_member_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\FamilyMember::class, 'targetAttribute' => ['family_member_id' => 'id']],
            [['resident_move_in_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\ResidentMoveIn::class, 'targetAttribute' => ['resident_move_in_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'resident_move_in_id' => Yii::t('common', 'Resident Move In ID'),
            'identity_number' => Yii::t('common', 'Identity Number'),
            'resident_name' => Yii::t('common', 'Resident Name'),
            'family_relationship' => Yii::t('common', 'Family Relationship'),
            'ktp_valid_until' => Yii::t('common', 'Ktp Valid Until'),
            'is_new_resident' => Yii::t('common', 'Is New Resident'),
            'family_member_id' => Yii::t('common', 'Family Member ID'),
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

    public static function find(): ResidentMoveInDetailQuery
    {
        return new ResidentMoveInDetailQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getFamilyMember(): ActiveQuery
    {
        return $this->hasOne(\common\models\FamilyMember::class, ['id' => 'family_member_id']);
    }

    public function getResidentMoveIn(): ActiveQuery
    {
        return $this->hasOne(\common\models\ResidentMoveIn::class, ['id' => 'resident_move_in_id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
