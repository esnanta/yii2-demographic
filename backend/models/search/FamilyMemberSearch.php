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
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['family_id'], 'integer'],
            [['resident_id'], 'integer'],
            [['family_relationship'], 'integer'],
            [['family_relationship'], 'in', 'range' => array_keys(\common\helpers\FamilyRelationshipHelper::getList())],
            [['start_date'], 'string'],
            [['end_date'], 'string'],
            [['notes'], 'string'],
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
    public function search(array $params): ActiveDataProvider
    {
        $query = FamilyMember::find()->with(array (
  0 => 'family',
  1 => 'resident',
));

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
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
