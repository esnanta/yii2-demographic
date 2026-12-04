<?php

namespace common\models\base;

use common\base\BaseActiveRecord;
use common\models\query\MarriageQuery;
use Yii;
use yii\db\ActiveQuery;

/**
 * Generated schema model for {{%marriage}}.
 * Do not edit; put custom logic in the extended model.
 *
 * @property int $id
 * @property int|null $groom_id
 * @property int|null $bride_id
 * @property string $groom_name
 * @property string $bride_name
 * @property string|null $proposal_date
 * @property string|null $proposal_place
 * @property string|null $engagement_date
 * @property string|null $engagement_place
 * @property string|null $marriage_date
 * @property string|null $reception_date
 * @property string|null $reception_place
 * @property string|null $divorce_date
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
 * @property \common\models\Resident|null $bride
 * @property \common\models\User|null $createdBy
 * @property \common\models\User|null $deletedBy
 * @property \common\models\Resident|null $groom
 * @property \common\models\User|null $updatedBy
 */
class Marriage extends BaseActiveRecord
{
    public static function tableName(): string
    {
        return '{{%marriage}}';
    }

    public function rules(): array
    {
        return [
            [['groom_id', 'bride_id', 'proposal_date', 'proposal_place', 'engagement_date', 'engagement_place', 'marriage_date', 'reception_date', 'reception_place', 'divorce_date', 'notes'], 'default', 'value' => null],
            [['groom_id', 'bride_id'], 'integer'],
            [['groom_name', 'bride_name'], 'required'],
            [['proposal_date', 'engagement_date', 'marriage_date', 'reception_date', 'divorce_date'], 'safe'],
            [['notes'], 'string'],
            [['groom_name', 'bride_name', 'proposal_place', 'engagement_place', 'reception_place'], 'string', 'max' => 200],
            [['bride_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['bride_id' => 'id']],
            [['groom_id'], 'exist', 'skipOnError' => true, 'targetClass' => \common\models\Resident::class, 'targetAttribute' => ['groom_id' => 'id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => Yii::t('common', 'ID'),
            'groom_id' => Yii::t('common', 'Groom ID'),
            'bride_id' => Yii::t('common', 'Bride ID'),
            'groom_name' => Yii::t('common', 'Groom Name'),
            'bride_name' => Yii::t('common', 'Bride Name'),
            'proposal_date' => Yii::t('common', 'Proposal Date'),
            'proposal_place' => Yii::t('common', 'Proposal Place'),
            'engagement_date' => Yii::t('common', 'Engagement Date'),
            'engagement_place' => Yii::t('common', 'Engagement Place'),
            'marriage_date' => Yii::t('common', 'Marriage Date'),
            'reception_date' => Yii::t('common', 'Reception Date'),
            'reception_place' => Yii::t('common', 'Reception Place'),
            'divorce_date' => Yii::t('common', 'Divorce Date'),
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

    public static function find(): MarriageQuery
    {
        return new MarriageQuery(static::class);
    }

    public function getBride(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'bride_id']);
    }

    public function getCreatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'created_by']);
    }

    public function getDeletedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'deleted_by']);
    }

    public function getGroom(): ActiveQuery
    {
        return $this->hasOne(\common\models\Resident::class, ['id' => 'groom_id']);
    }

    public function getUpdatedBy(): ActiveQuery
    {
        return $this->hasOne(\common\models\User::class, ['id' => 'updated_by']);
    }
}
