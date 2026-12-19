<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\ResidentQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%resident}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property string|null $identity_number
 * @property string $resident_name
 * @property int|null $sex_code
 * @property string|null $birth_place
 * @property string|null $birth_date
 * @property int|null $blood_type
 * @property int|null $religion_id
 * @property int|null $education_id
 * @property int|null $occupation_id
 * @property int|null $income_id
 * @property int|null $marital_status
 * @property int $life_status
 * @property int $domicile_status
 * @property int|null $nationality_id
 * @property string|null $passport_number
 * @property string|null $stay_permit_number
 * @property string|null $father_name
 * @property string|null $mother_name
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
 * @property \common\models\Birth|null $birth
 * @property \common\models\Birth[] $births
 * @property \common\models\Birth[] $births0
 * @property \common\models\Birth[] $births1
 * @property \common\models\User|null $createdBy
 * @property \common\models\Deceased|null $deceased
 * @property \common\models\Deceased[] $deceaseds
 * @property \common\models\User|null $deletedBy
 * @property \common\models\Disability[] $disabilities
 * @property \common\models\Education|null $education
 * @property \common\models\Family[] $families
 * @property \common\models\FamilyMember[] $familyMembers
 * @property \common\models\Income|null $income
 * @property \common\models\Marriage[] $marriages
 * @property \common\models\Marriage[] $marriages0
 * @property \common\models\Nationality|null $nationality
 * @property \common\models\Occupation|null $occupation
 * @property \common\models\Religion|null $religion
 * @property \common\models\ResidentDisability[] $residentDisabilities
 * @property \common\models\ResidentMoveOutDetail[] $residentMoveOutDetails
 * @property \common\models\ResidentMoveOut[] $residentMoveOuts
 * @property \common\models\ResidentMoveOut[] $residentMoveOuts0
 * @property \common\models\User|null $updatedBy
 */
class Resident extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%resident}}';
    }

    public function rules(): array
    {
        return [
            [['life_status'], 'default', 'value' => 1],
            [['domicile_status'], 'default', 'value' => 1],
            [['identity_number', 'sex_code', 'birth_place', 'birth_date', 'blood_type', 'religion_id', 'education_id', 'occupation_id', 'income_id', 'marital_status', 'nationality_id', 'passport_number', 'stay_permit_number', 'father_name', 'mother_name', 'notes'], 'default', 'value' => null],
            [['resident_name'], 'required'],
            [['sex_code', 'blood_type', 'religion_id', 'education_id', 'occupation_id', 'income_id', 'marital_status', 'life_status', 'domicile_status', 'nationality_id'], 'integer'],
            [['birth_date'], 'safe'],
            [['notes'], 'string'],
            [['identity_number'], 'string', 'max' => 16],
            [['resident_name'], 'string', 'max' => 200],
            [['birth_place'], 'string', 'max' => 100],
            [['passport_number', 'stay_permit_number'], 'string', 'max' => 50],
            [['father_name', 'mother_name'], 'string', 'max' => 150],
            [['identity_number'], 'unique', 'filter' => static fn (\yii\db\ActiveQuery $query) => $query->withDeleted()],
            [['education_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Education::class, 'targetAttribute' => ['education_id' => 'id']],
            [['income_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Income::class, 'targetAttribute' => ['income_id' => 'id']],
            [['nationality_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Nationality::class, 'targetAttribute' => ['nationality_id' => 'id']],
            [['occupation_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Occupation::class, 'targetAttribute' => ['occupation_id' => 'id']],
            [['religion_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Religion::class, 'targetAttribute' => ['religion_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'identity_number' => Yii::t('common', 'Identity Number'),
            'resident_name' => Yii::t('common', 'Resident Name'),
            'sex_code' => Yii::t('common', 'Sex Code'),
            'birth_place' => Yii::t('common', 'Birth Place'),
            'birth_date' => Yii::t('common', 'Birth Date'),
            'blood_type' => Yii::t('common', 'Blood Type'),
            'religion_id' => Yii::t('common', 'Religion ID'),
            'education_id' => Yii::t('common', 'Education ID'),
            'occupation_id' => Yii::t('common', 'Occupation ID'),
            'income_id' => Yii::t('common', 'Income ID'),
            'marital_status' => Yii::t('common', 'Marital Status'),
            'life_status' => Yii::t('common', 'Life Status'),
            'domicile_status' => Yii::t('common', 'Domicile Status'),
            'nationality_id' => Yii::t('common', 'Nationality ID'),
            'passport_number' => Yii::t('common', 'Passport Number'),
            'stay_permit_number' => Yii::t('common', 'Stay Permit Number'),
            'father_name' => Yii::t('common', 'Father Name'),
            'mother_name' => Yii::t('common', 'Mother Name'),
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

    public static function find(): ResidentQuery
    {
        return new ResidentQuery(static::class);
    }

    public function getBirth(): ActiveQuery
    {
        return $this->hasOne(\common\models\Birth::class, ['resident_id' => 'id']);
    }

    public function getBirths(): ActiveQuery
    {
        return $this->hasMany(\common\models\Birth::class, ['father_id' => 'id']);
    }

    public function getBirths0(): ActiveQuery
    {
        return $this->hasMany(\common\models\Birth::class, ['informant_id' => 'id']);
    }

    public function getBirths1(): ActiveQuery
    {
        return $this->hasMany(\common\models\Birth::class, ['mother_id' => 'id']);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeceased(): ActiveQuery
    {
        return $this->hasOne(\common\models\Deceased::class, ['resident_id' => 'id']);
    }

    public function getDeceaseds(): ActiveQuery
    {
        return $this->hasMany(\common\models\Deceased::class, ['informant_id' => 'id']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getDisabilities(): ActiveQuery
    {
        return $this->hasMany(\common\models\Disability::class, ['id' => 'disability_id'])->viaTable('{{%resident_disability}}', ['resident_id' => 'id']);
    }

    public function getEducation(): ActiveQuery
    {
        return $this->hasOne(\common\models\Education::class, ['id' => 'education_id']);
    }

    public function getFamilies(): ActiveQuery
    {
        return $this->hasMany(\common\models\Family::class, ['head_id' => 'id']);
    }

    public function getFamilyMembers(): ActiveQuery
    {
        return $this->hasMany(\common\models\FamilyMember::class, ['resident_id' => 'id']);
    }

    public function getIncome(): ActiveQuery
    {
        return $this->hasOne(\common\models\Income::class, ['id' => 'income_id']);
    }

    public function getMarriages(): ActiveQuery
    {
        return $this->hasMany(\common\models\Marriage::class, ['bride_id' => 'id']);
    }

    public function getMarriages0(): ActiveQuery
    {
        return $this->hasMany(\common\models\Marriage::class, ['groom_id' => 'id']);
    }

    public function getNationality(): ActiveQuery
    {
        return $this->hasOne(\common\models\Nationality::class, ['id' => 'nationality_id']);
    }

    public function getOccupation(): ActiveQuery
    {
        return $this->hasOne(\common\models\Occupation::class, ['id' => 'occupation_id']);
    }

    public function getReligion(): ActiveQuery
    {
        return $this->hasOne(\common\models\Religion::class, ['id' => 'religion_id']);
    }

    public function getResidentDisabilities(): ActiveQuery
    {
        return $this->hasMany(\common\models\ResidentDisability::class, ['resident_id' => 'id']);
    }

    public function getResidentMoveOutDetails(): ActiveQuery
    {
        return $this->hasMany(\common\models\ResidentMoveOutDetail::class, ['resident_id' => 'id']);
    }

    public function getResidentMoveOuts(): ActiveQuery
    {
        return $this->hasMany(\common\models\ResidentMoveOut::class, ['applicant_id' => 'id']);
    }

    public function getResidentMoveOuts0(): ActiveQuery
    {
        return $this->hasMany(\common\models\ResidentMoveOut::class, ['id' => 'resident_move_out_id'])->viaTable('{{%resident_move_out_detail}}', ['resident_id' => 'id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
