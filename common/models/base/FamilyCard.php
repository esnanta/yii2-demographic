<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\FamilyCardQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%family_card}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int $family_id
 * @property string|null $family_card_number
 * @property string|null $issued_date
 * @property string|null $document_path
 * @property string|null $notes
 * @property string $created_at
 * @property int|null $created_by
 * @property string|null $updated_at
 * @property int|null $updated_by
 * @property int $is_deleted
 * @property string|null $deleted_at
 * @property int|null $deleted_by
 * @property string $uuid
 * @property \common\models\User|null $createdBy
 * @property \common\models\User|null $deletedBy
 * @property \common\models\Family|null $family
 * @property \common\models\User|null $updatedBy
 */
class FamilyCard extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%family_card}}';
    }

    public function rules(): array
    {
        return [
            [['family_card_number', 'issued_date', 'document_path', 'notes'], 'default', 'value' => null],
            [['family_id'], 'required'],
            [['family_id'], 'integer'],
            [['issued_date'], 'safe'],
            [['notes'], 'string'],
            [['family_card_number'], 'string', 'max' => 16],
            [['document_path'], 'string', 'max' => 255],
            [['family_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Family::class, 'targetAttribute' => ['family_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'family_id' => Yii::t('common', 'Family ID'),
            'family_card_number' => Yii::t('common', 'Family Card Number'),
            'issued_date' => Yii::t('common', 'Issued Date'),
            'document_path' => Yii::t('common', 'Document Path'),
            'notes' => Yii::t('common', 'Notes'),
            'created_at' => Yii::t('common', 'Created At'),
            'created_by' => Yii::t('common', 'Created By'),
            'updated_at' => Yii::t('common', 'Updated At'),
            'updated_by' => Yii::t('common', 'Updated By'),
            'is_deleted' => Yii::t('common', 'Is Deleted'),
            'deleted_at' => Yii::t('common', 'Deleted At'),
            'deleted_by' => Yii::t('common', 'Deleted By'),
            'uuid' => Yii::t('common', 'Uuid'),
        ];
    }

    public static function find(): FamilyCardQuery
    {
        return new FamilyCardQuery(static::class);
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

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
