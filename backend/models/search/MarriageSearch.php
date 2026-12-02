<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Marriage;

/**
 * MarriageSearch represents the model behind the search form about `common\models\Marriage`.
 */
class MarriageSearch extends Marriage
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['groom_id'], 'integer'],
            [['bride_id'], 'integer'],
            [['groom_name'], 'string'],
            [['bride_name'], 'string'],
            [['proposal_date'], 'string'],
            [['proposal_place'], 'string'],
            [['engagement_date'], 'string'],
            [['engagement_place'], 'string'],
            [['marriage_date'], 'string'],
            [['reception_date'], 'string'],
            [['reception_place'], 'string'],
            [['divorce_date'], 'string'],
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
        $query = Marriage::find()->with(['groom', 'bride']);

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['groom_id' => $this->groom_id]);
        $query->andFilterWhere(['bride_id' => $this->bride_id]);
        $query->andFilterWhere(['like', 'groom_name', $this->groom_name]);
        $query->andFilterWhere(['like', 'bride_name', $this->bride_name]);
        $query->andFilterWhere(['proposal_date' => $this->proposal_date]);
        $query->andFilterWhere(['like', 'proposal_place', $this->proposal_place]);
        $query->andFilterWhere(['engagement_date' => $this->engagement_date]);
        $query->andFilterWhere(['like', 'engagement_place', $this->engagement_place]);
        $query->andFilterWhere(['marriage_date' => $this->marriage_date]);
        $query->andFilterWhere(['reception_date' => $this->reception_date]);
        $query->andFilterWhere(['like', 'reception_place', $this->reception_place]);
        $query->andFilterWhere(['divorce_date' => $this->divorce_date]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
