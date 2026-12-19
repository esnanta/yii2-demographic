<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\ResidentMoveInQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%resident_move_in}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $movement_scope
 * @property string|null $document_number
 * @property string $issued_date
 * @property string|null $arrival_date
 * @property string|null $applicant_identity_number
 * @property string $applicant_name
 * @property string|null $origin_family_register_number
 * @property string|null $origin_head_name
 * @property string|null $origin_address
 * @property string|null $origin_rt
 * @property string|null $origin_rw
 * @property string|null $origin_village_name
 * @property string|null $origin_district_name
 * @property string|null $origin_regency_name
 * @property string|null $origin_province_name
 * @property string|null $origin_postal_code
 * @property string|null $origin_phone
 * @property int|null $destination_family_register_status
 * @property int|null $destination_family_id
 * @property string|null $destination_family_register_number
 * @property string|null $destination_head_identity_number
 * @property string|null $destination_head_name
 * @property string|null $destination_address
 * @property string|null $destination_rt
 * @property string|null $destination_rw
 * @property int|null $destination_village_id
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
 * @property \common\models\Family|null $destinationFamily
 * @property \common\models\Village|null $destinationVillage
 * @property \common\models\ResidentMoveInDetail[] $residentMoveInDetails
 * @property \common\models\User|null $updatedBy
 */
class ResidentMoveIn extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%resident_move_in}}';
    }

    public function rules(): array
    {
        return [
            [['document_number', 'arrival_date', 'applicant_identity_number', 'origin_family_register_number', 'origin_head_name', 'origin_address', 'origin_rt', 'origin_rw', 'origin_village_name', 'origin_district_name', 'origin_regency_name', 'origin_province_name', 'origin_postal_code', 'origin_phone', 'destination_family_register_status', 'destination_family_id', 'destination_family_register_number', 'destination_head_identity_number', 'destination_head_name', 'destination_address', 'destination_rt', 'destination_rw', 'destination_village_id', 'notes'], 'default', 'value' => null],
            [['movement_scope', 'issued_date', 'applicant_name'], 'required'],
            [['movement_scope', 'destination_family_register_status', 'destination_family_id', 'destination_village_id'], 'integer'],
            [['issued_date', 'arrival_date'], 'safe'],
            [['origin_address', 'destination_address', 'notes'], 'string'],
            [['document_number'], 'string', 'max' => 100],
            [['applicant_identity_number', 'origin_family_register_number', 'destination_family_register_number', 'destination_head_identity_number'], 'string', 'max' => 16],
            [['applicant_name', 'origin_head_name', 'destination_head_name'], 'string', 'max' => 200],
            [['origin_rt', 'origin_rw', 'destination_rt', 'destination_rw'], 'string', 'max' => 3],
            [['origin_village_name', 'origin_district_name', 'origin_regency_name', 'origin_province_name'], 'string', 'max' => 150],
            [['origin_postal_code'], 'string', 'max' => 5],
            [['origin_phone'], 'string', 'max' => 30],
            [['destination_family_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Family::class, 'targetAttribute' => ['destination_family_id' => 'id']],
            [['destination_village_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Village::class, 'targetAttribute' => ['destination_village_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'movement_scope' => Yii::t('common', 'Movement Scope'),
            'document_number' => Yii::t('common', 'Document Number'),
            'issued_date' => Yii::t('common', 'Issued Date'),
            'arrival_date' => Yii::t('common', 'Arrival Date'),
            'applicant_identity_number' => Yii::t('common', 'Applicant Identity Number'),
            'applicant_name' => Yii::t('common', 'Applicant Name'),
            'origin_family_register_number' => Yii::t('common', 'Origin Family Register Number'),
            'origin_head_name' => Yii::t('common', 'Origin Head Name'),
            'origin_address' => Yii::t('common', 'Origin Address'),
            'origin_rt' => Yii::t('common', 'Origin Rt'),
            'origin_rw' => Yii::t('common', 'Origin Rw'),
            'origin_village_name' => Yii::t('common', 'Origin Village Name'),
            'origin_district_name' => Yii::t('common', 'Origin District Name'),
            'origin_regency_name' => Yii::t('common', 'Origin Regency Name'),
            'origin_province_name' => Yii::t('common', 'Origin Province Name'),
            'origin_postal_code' => Yii::t('common', 'Origin Postal Code'),
            'origin_phone' => Yii::t('common', 'Origin Phone'),
            'destination_family_register_status' => Yii::t('common', 'Destination Family Register Status'),
            'destination_family_id' => Yii::t('common', 'Destination Family ID'),
            'destination_family_register_number' => Yii::t('common', 'Destination Family Register Number'),
            'destination_head_identity_number' => Yii::t('common', 'Destination Head Identity Number'),
            'destination_head_name' => Yii::t('common', 'Destination Head Name'),
            'destination_address' => Yii::t('common', 'Destination Address'),
            'destination_rt' => Yii::t('common', 'Destination Rt'),
            'destination_rw' => Yii::t('common', 'Destination Rw'),
            'destination_village_id' => Yii::t('common', 'Destination Village ID'),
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

    public static function find(): ResidentMoveInQuery
    {
        return new ResidentMoveInQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getDestinationFamily(): ActiveQuery
    {
        return $this->hasOne(\common\models\Family::class, ['id' => 'destination_family_id']);
    }

    public function getDestinationVillage(): ActiveQuery
    {
        return $this->hasOne(\common\models\Village::class, ['id' => 'destination_village_id']);
    }

    public function getResidentMoveInDetails(): ActiveQuery
    {
        return $this->hasMany(\common\models\ResidentMoveInDetail::class, ['resident_move_in_id' => 'id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
