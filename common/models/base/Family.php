<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\FamilyQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%family}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int|null $head_id
 * @property string|null $family_register_number
 * @property string|null $address
 * @property string|null $rt
 * @property string|null $rw
 * @property int|null $province_id
 * @property int|null $regency_id
 * @property int|null $district_id
 * @property int|null $village_id
 * @property string|null $postal_code
 * @property string|null $issued_date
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
 * @property \common\models\District|null $district
 * @property \common\models\FamilyMember[] $familyMembers
 * @property \common\models\Resident|null $head
 * @property \common\models\Province|null $province
 * @property \common\models\Regency|null $regency
 * @property \common\models\User|null $updatedBy
 * @property \common\models\Village|null $village
 */
class Family extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%family}}';
    }

    public function rules(): array
    {
        return [
            [['head_id', 'family_register_number', 'address', 'rt', 'rw', 'province_id', 'regency_id', 'district_id', 'village_id', 'postal_code', 'issued_date', 'notes'], 'default', 'value' => null],
            [['head_id', 'province_id', 'regency_id', 'district_id', 'village_id'], 'integer'],
            [['address', 'notes'], 'string'],
            [['issued_date'], 'safe'],
            [['family_register_number'], 'string', 'max' => 16],
            [['rt', 'rw'], 'string', 'max' => 3],
            [['postal_code'], 'string', 'max' => 5],
            [['family_register_number'], 'unique', 'filter' => static fn ($query) => $query->withDeleted()],
            [['district_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\District::class, 'targetAttribute' => ['district_id' => 'id']],
            [['head_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['head_id' => 'id']],
            [['province_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Province::class, 'targetAttribute' => ['province_id' => 'id']],
            [['regency_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Regency::class, 'targetAttribute' => ['regency_id' => 'id']],
            [['village_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Village::class, 'targetAttribute' => ['village_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'head_id' => Yii::t('common', 'Head ID'),
            'family_register_number' => Yii::t('common', 'Family Register Number'),
            'address' => Yii::t('common', 'Address'),
            'rt' => Yii::t('common', 'Rt'),
            'rw' => Yii::t('common', 'Rw'),
            'province_id' => Yii::t('common', 'Province ID'),
            'regency_id' => Yii::t('common', 'Regency ID'),
            'district_id' => Yii::t('common', 'District ID'),
            'village_id' => Yii::t('common', 'Village ID'),
            'postal_code' => Yii::t('common', 'Postal Code'),
            'issued_date' => Yii::t('common', 'Issued Date'),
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

    public static function find(): FamilyQuery
    {
        return new FamilyQuery(static::class);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getDistrict(): ActiveQuery
    {
        return $this->hasOne(\common\models\District::class, ['id' => 'district_id']);
    }

    public function getFamilyMembers(): ActiveQuery
    {
        return $this->hasMany(\common\models\FamilyMember::class, ['family_id' => 'id']);
    }

    public function getHead(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'head_id']);
    }

    public function getProvince(): ActiveQuery
    {
        return $this->hasOne(\common\models\Province::class, ['id' => 'province_id']);
    }

    public function getRegency(): ActiveQuery
    {
        return $this->hasOne(\common\models\Regency::class, ['id' => 'regency_id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }

    public function getVillage(): ActiveQuery
    {
        return $this->hasOne(\common\models\Village::class, ['id' => 'village_id']);
    }
}
