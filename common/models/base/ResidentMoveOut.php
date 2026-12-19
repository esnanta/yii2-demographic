<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\ResidentMoveOutQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%resident_move_out}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $movement_scope
 * @property string|null $document_number
 * @property string $issued_date
 * @property string|null $move_date
 * @property int $applicant_id
 * @property int|null $move_reason
 * @property string|null $move_reason_other
 * @property int|null $movement_kind
 * @property int|null $remaining_family_register_status
 * @property int|null $moving_family_register_status
 * @property string|null $destination_address
 * @property string|null $destination_rt
 * @property string|null $destination_rw
 * @property string|null $destination_village_name
 * @property string|null $destination_district_name
 * @property string|null $destination_regency_name
 * @property string|null $destination_province_name
 * @property string|null $destination_postal_code
 * @property string|null $destination_phone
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
 * @property \common\models\Resident|null $applicant
 * @property \common\models\User|null $createdBy
 * @property \common\models\User|null $deletedBy
 * @property \common\models\ResidentMoveOutDetail[] $residentMoveOutDetails
 * @property \common\models\Resident[] $residents
 * @property \common\models\User|null $updatedBy
 */
class ResidentMoveOut extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%resident_move_out}}';
    }

    public function rules(): array
    {
        return [
            [['document_number', 'move_date', 'move_reason', 'move_reason_other', 'movement_kind', 'remaining_family_register_status', 'moving_family_register_status', 'destination_address', 'destination_rt', 'destination_rw', 'destination_village_name', 'destination_district_name', 'destination_regency_name', 'destination_province_name', 'destination_postal_code', 'destination_phone', 'notes'], 'default', 'value' => null],
            [['movement_scope', 'issued_date', 'applicant_id'], 'required'],
            [['movement_scope', 'applicant_id', 'move_reason', 'movement_kind', 'remaining_family_register_status', 'moving_family_register_status'], 'integer'],
            [['issued_date', 'move_date'], 'safe'],
            [['destination_address', 'notes'], 'string'],
            [['document_number'], 'string', 'max' => 100],
            [['move_reason_other'], 'string', 'max' => 200],
            [['destination_rt', 'destination_rw'], 'string', 'max' => 3],
            [['destination_village_name', 'destination_district_name', 'destination_regency_name', 'destination_province_name'], 'string', 'max' => 150],
            [['destination_postal_code'], 'string', 'max' => 5],
            [['destination_phone'], 'string', 'max' => 30],
            [['applicant_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['applicant_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'movement_scope' => Yii::t('common', 'Movement Scope'),
            'document_number' => Yii::t('common', 'Document Number'),
            'issued_date' => Yii::t('common', 'Issued Date'),
            'move_date' => Yii::t('common', 'Move Date'),
            'applicant_id' => Yii::t('common', 'Applicant ID'),
            'move_reason' => Yii::t('common', 'Move Reason'),
            'move_reason_other' => Yii::t('common', 'Move Reason Other'),
            'movement_kind' => Yii::t('common', 'Movement Kind'),
            'remaining_family_register_status' => Yii::t('common', 'Remaining Family Register Status'),
            'moving_family_register_status' => Yii::t('common', 'Moving Family Register Status'),
            'destination_address' => Yii::t('common', 'Destination Address'),
            'destination_rt' => Yii::t('common', 'Destination Rt'),
            'destination_rw' => Yii::t('common', 'Destination Rw'),
            'destination_village_name' => Yii::t('common', 'Destination Village Name'),
            'destination_district_name' => Yii::t('common', 'Destination District Name'),
            'destination_regency_name' => Yii::t('common', 'Destination Regency Name'),
            'destination_province_name' => Yii::t('common', 'Destination Province Name'),
            'destination_postal_code' => Yii::t('common', 'Destination Postal Code'),
            'destination_phone' => Yii::t('common', 'Destination Phone'),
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

    public static function find(): ResidentMoveOutQuery
    {
        return new ResidentMoveOutQuery(static::class);
    }

    public function getApplicant(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'applicant_id']);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getResidentMoveOutDetails(): ActiveQuery
    {
        return $this->hasMany(\common\models\ResidentMoveOutDetail::class, ['resident_move_out_id' => 'id']);
    }

    public function getResidents(): ActiveQuery
    {
        return $this->hasMany(\common\models\Resident::class, ['id' => 'resident_id'])->viaTable('{{%resident_move_out_detail}}', ['resident_move_out_id' => 'id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
