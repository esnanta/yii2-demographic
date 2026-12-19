<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\ResidentMoveOutDetailQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%resident_move_out_detail}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $resident_move_out_id
 * @property int $resident_id
 * @property string|null $ktp_valid_until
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
 * @property \common\models\Resident|null $resident
 * @property \common\models\ResidentMoveOut|null $residentMoveOut
 * @property \common\models\User|null $updatedBy
 */
class ResidentMoveOutDetail extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%resident_move_out_detail}}';
    }

    public function rules(): array
    {
        return [
            [['ktp_valid_until', 'family_member_id', 'notes'], 'default', 'value' => null],
            [['resident_move_out_id', 'resident_id'], 'required'],
            [['resident_move_out_id', 'resident_id', 'family_member_id'], 'integer'],
            [['notes'], 'string'],
            [['ktp_valid_until'], 'string', 'max' => 50],
            [['resident_move_out_id', 'resident_id'], 'unique', 'targetAttribute' => ['resident_move_out_id', 'resident_id'], 'filter' => static fn (\yii\db\ActiveQuery $query) => $query->withDeleted()],
            [['family_member_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\FamilyMember::class, 'targetAttribute' => ['family_member_id' => 'id']],
            [['resident_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['resident_id' => 'id']],
            [['resident_move_out_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\ResidentMoveOut::class, 'targetAttribute' => ['resident_move_out_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'resident_move_out_id' => Yii::t('common', 'Resident Move Out ID'),
            'resident_id' => Yii::t('common', 'Resident ID'),
            'ktp_valid_until' => Yii::t('common', 'Ktp Valid Until'),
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

    public static function find(): ResidentMoveOutDetailQuery
    {
        return new ResidentMoveOutDetailQuery(static::class);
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

    public function getResident(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'resident_id']);
    }

    public function getResidentMoveOut(): ActiveQuery
    {
        return $this->hasOne(\common\models\ResidentMoveOut::class, ['id' => 'resident_move_out_id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
