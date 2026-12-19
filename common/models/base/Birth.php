<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\BirthQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%birth}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property string|null $document_number
 * @property string $issued_date
 * @property int|null $family_id
 * @property string|null $head_of_family_name
 * @property int $resident_id
 * @property int|null $family_member_id
 * @property string|null $birth_time
 * @property int|null $birth_type
 * @property float|null $birth_weight
 * @property float|null $birth_length
 * @property int|null $birth_order
 * @property int|null $mother_id
 * @property string|null $mother_name
 * @property string|null $mother_identity_number
 * @property string|null $mother_birth_date
 * @property string|null $mother_occupation
 * @property string|null $mother_address
 * @property int|null $father_id
 * @property string|null $father_name
 * @property string|null $father_identity_number
 * @property string|null $father_birth_date
 * @property string|null $father_occupation
 * @property string|null $father_address
 * @property int|null $informant_id
 * @property string|null $informant_name
 * @property string|null $informant_identity_number
 * @property string|null $informant_birth_date
 * @property string|null $informant_occupation
 * @property string|null $informant_address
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
 * @property \common\models\FamilyMember|null $familyMember
 * @property \common\models\Resident|null $father
 * @property \common\models\Resident|null $informant
 * @property \common\models\Resident|null $mother
 * @property \common\models\Resident|null $resident
 * @property \common\models\User|null $updatedBy
 */
class Birth extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%birth}}';
    }

    public function rules(): array
    {
        return [
            [['document_number', 'family_id', 'head_of_family_name', 'family_member_id', 'birth_time', 'birth_type', 'birth_weight', 'birth_length', 'birth_order', 'mother_id', 'mother_name', 'mother_identity_number', 'mother_birth_date', 'mother_occupation', 'mother_address', 'father_id', 'father_name', 'father_identity_number', 'father_birth_date', 'father_occupation', 'father_address', 'informant_id', 'informant_name', 'informant_identity_number', 'informant_birth_date', 'informant_occupation', 'informant_address', 'notes'], 'default', 'value' => null],
            [['issued_date', 'resident_id'], 'required'],
            [['issued_date', 'birth_time', 'mother_birth_date', 'father_birth_date', 'informant_birth_date'], 'safe'],
            [['family_id', 'resident_id', 'family_member_id', 'birth_type', 'birth_order', 'mother_id', 'father_id', 'informant_id'], 'integer'],
            [['birth_weight', 'birth_length'], 'number'],
            [['mother_address', 'father_address', 'informant_address', 'notes'], 'string'],
            [['document_number'], 'string', 'max' => 100],
            [['head_of_family_name', 'mother_name', 'father_name', 'informant_name'], 'string', 'max' => 200],
            [['mother_identity_number', 'father_identity_number', 'informant_identity_number'], 'string', 'max' => 16],
            [['mother_occupation', 'father_occupation', 'informant_occupation'], 'string', 'max' => 150],
            [['resident_id'], 'unique', 'filter' => static fn (\yii\db\ActiveQuery $query) => $query->withDeleted()],
            [['family_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Family::class, 'targetAttribute' => ['family_id' => 'id']],
            [['family_member_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\FamilyMember::class, 'targetAttribute' => ['family_member_id' => 'id']],
            [['father_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['father_id' => 'id']],
            [['informant_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['informant_id' => 'id']],
            [['mother_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['mother_id' => 'id']],
            [['resident_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['resident_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'document_number' => Yii::t('common', 'Document Number'),
            'issued_date' => Yii::t('common', 'Issued Date'),
            'family_id' => Yii::t('common', 'Family ID'),
            'head_of_family_name' => Yii::t('common', 'Head Of Family Name'),
            'resident_id' => Yii::t('common', 'Resident ID'),
            'family_member_id' => Yii::t('common', 'Family Member ID'),
            'birth_time' => Yii::t('common', 'Birth Time'),
            'birth_type' => Yii::t('common', 'Birth Type'),
            'birth_weight' => Yii::t('common', 'Birth Weight'),
            'birth_length' => Yii::t('common', 'Birth Length'),
            'birth_order' => Yii::t('common', 'Birth Order'),
            'mother_id' => Yii::t('common', 'Mother ID'),
            'mother_name' => Yii::t('common', 'Mother Name'),
            'mother_identity_number' => Yii::t('common', 'Mother Identity Number'),
            'mother_birth_date' => Yii::t('common', 'Mother Birth Date'),
            'mother_occupation' => Yii::t('common', 'Mother Occupation'),
            'mother_address' => Yii::t('common', 'Mother Address'),
            'father_id' => Yii::t('common', 'Father ID'),
            'father_name' => Yii::t('common', 'Father Name'),
            'father_identity_number' => Yii::t('common', 'Father Identity Number'),
            'father_birth_date' => Yii::t('common', 'Father Birth Date'),
            'father_occupation' => Yii::t('common', 'Father Occupation'),
            'father_address' => Yii::t('common', 'Father Address'),
            'informant_id' => Yii::t('common', 'Informant ID'),
            'informant_name' => Yii::t('common', 'Informant Name'),
            'informant_identity_number' => Yii::t('common', 'Informant Identity Number'),
            'informant_birth_date' => Yii::t('common', 'Informant Birth Date'),
            'informant_occupation' => Yii::t('common', 'Informant Occupation'),
            'informant_address' => Yii::t('common', 'Informant Address'),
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

    public static function find(): BirthQuery
    {
        return new BirthQuery(static::class);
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

    public function getFamilyMember(): ActiveQuery
    {
        return $this->hasOne(\common\models\FamilyMember::class, ['id' => 'family_member_id']);
    }

    public function getFather(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'father_id']);
    }

    public function getInformant(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'informant_id']);
    }

    public function getMother(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'mother_id']);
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
