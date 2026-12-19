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
 * @property string|null $document_number
 * @property string $issued_date
 * @property int $resident_id
 * @property int|null $family_member_id
 * @property string $death_date
 * @property string|null $death_time
 * @property string|null $death_place
 * @property string|null $death_cause
 * @property string|null $burial_date
 * @property string|null $burial_place
 * @property int|null $informant_id
 * @property string|null $informant_name
 * @property string|null $informant_identity_number
 * @property string|null $informant_relationship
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
 * @property \common\models\FamilyMember|null $familyMember
 * @property \common\models\Resident|null $informant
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
            [['document_number', 'family_member_id', 'death_time', 'death_place', 'death_cause', 'burial_date', 'burial_place', 'informant_id', 'informant_name', 'informant_identity_number', 'informant_relationship', 'informant_address', 'notes'], 'default', 'value' => null],
            [['issued_date', 'resident_id', 'death_date'], 'required'],
            [['issued_date', 'death_date', 'death_time', 'burial_date'], 'safe'],
            [['resident_id', 'family_member_id', 'informant_id'], 'integer'],
            [['informant_address', 'notes'], 'string'],
            [['document_number', 'informant_relationship'], 'string', 'max' => 100],
            [['death_place', 'death_cause', 'burial_place', 'informant_name'], 'string', 'max' => 200],
            [['informant_identity_number'], 'string', 'max' => 16],
            [['resident_id'], 'unique', 'filter' => static fn (\yii\db\ActiveQuery $query) => $query->withDeleted()],
            [['family_member_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\FamilyMember::class, 'targetAttribute' => ['family_member_id' => 'id']],
            [['informant_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['informant_id' => 'id']],
            [['resident_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['resident_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'document_number' => Yii::t('common', 'Document Number'),
            'issued_date' => Yii::t('common', 'Issued Date'),
            'resident_id' => Yii::t('common', 'Resident ID'),
            'family_member_id' => Yii::t('common', 'Family Member ID'),
            'death_date' => Yii::t('common', 'Death Date'),
            'death_time' => Yii::t('common', 'Death Time'),
            'death_place' => Yii::t('common', 'Death Place'),
            'death_cause' => Yii::t('common', 'Death Cause'),
            'burial_date' => Yii::t('common', 'Burial Date'),
            'burial_place' => Yii::t('common', 'Burial Place'),
            'informant_id' => Yii::t('common', 'Informant ID'),
            'informant_name' => Yii::t('common', 'Informant Name'),
            'informant_identity_number' => Yii::t('common', 'Informant Identity Number'),
            'informant_relationship' => Yii::t('common', 'Informant Relationship'),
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

    public function getFamilyMember(): ActiveQuery
    {
        return $this->hasOne(\common\models\FamilyMember::class, ['id' => 'family_member_id']);
    }

    public function getInformant(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'informant_id']);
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
