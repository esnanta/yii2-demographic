<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Deceased;

/**
 * DeceasedSearch represents the model behind the search form about `common\models\Deceased`.
 */
class DeceasedSearch extends Deceased
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['resident_id'], 'integer'],
            [['death_date'], 'string'],
            [['burial_date'], 'string'],
            [['burial_place'], 'string'],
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
        $query = Deceased::find()->with(array (
  0 => 'resident',
));

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['resident_id' => $this->resident_id]);
        $query->andFilterWhere(['death_date' => $this->death_date]);
        $query->andFilterWhere(['burial_date' => $this->burial_date]);
        $query->andFilterWhere(['like', 'burial_place', $this->burial_place]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
