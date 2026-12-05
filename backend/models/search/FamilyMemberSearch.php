<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\FamilyMember;

/**
 * FamilyMemberSearch represents the model behind the search form about `common\models\FamilyMember`.
 */
class FamilyMemberSearch extends FamilyMember
{
    public $membershipStatus;

    public static function membershipStatuses(): array
    {
        return ['current' => \Yii::t('common', 'Current membership'), 'ended' => \Yii::t('common', 'Ended membership'), 'future' => \Yii::t('common', 'Future membership')];
    }

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['family_id'], 'integer', 'min' => 1],
            [['resident_id'], 'integer', 'min' => 1],
            [['family_relationship'], 'integer'],
            [['family_relationship'], 'in', 'range' => array_keys(\common\helpers\FamilyRelationshipHelper::getList())],
            [['start_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['end_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['notes'], 'string'],
            ['membershipStatus', 'in', 'range' => array_keys(self::membershipStatuses())],
        ];
    }

    /**
     * @inheritdoc
     */
    public function scenarios(): array
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search(array $params, string $visibility = 'active'): ActiveDataProvider
    {
        $query = FamilyMember::find()->with(array (
  0 => 'family',
  1 => 'resident',
));

        if ($visibility === 'deleted') {
            $query->deleted();
        } elseif ($visibility === 'all') {
            $query->withDeleted();
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['defaultPageSize' => 20, 'pageSizeLimit' => [1, 100]],
            'sort' => [
                'attributes' => ['id', 'family_id', 'resident_id', 'family_relationship', 'start_date', 'end_date', 'notes'],
                'defaultOrder' => ['family_id' => SORT_ASC, 'start_date' => SORT_DESC, 'id' => SORT_ASC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $today = date('Y-m-d');
        if ($this->membershipStatus === 'current') {
            $query->current($today);
        } elseif ($this->membershipStatus === 'ended') {
            $query->andWhere(['<=', 'end_date', $today]);
        } elseif ($this->membershipStatus === 'future') {
            $query->andWhere(['>', 'start_date', $today]);
        }

        $query->andFilterWhere(['family_id' => $this->family_id]);
        $query->andFilterWhere(['resident_id' => $this->resident_id]);
        $query->andFilterWhere(['family_relationship' => $this->family_relationship]);
        $query->andFilterWhere(['start_date' => $this->start_date]);
        $query->andFilterWhere(['end_date' => $this->end_date]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
