<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\District;

/**
 * DistrictSearch represents the model behind the search form about `common\models\District`.
 */
class DistrictSearch extends District
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['title'], 'string'],
            [['description'], 'string'],
            [['regency_id'], 'integer', 'min' => 1],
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
        $query = District::find()->with(array (
  0 => 'regency',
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
                'attributes' => ['id', 'title', 'description', 'regency_id'],
                'defaultOrder' => ['title' => SORT_ASC, 'id' => SORT_ASC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['like', 'title', $this->title]);
        $query->andFilterWhere(['like', 'description', $this->description]);
        $query->andFilterWhere(['regency_id' => $this->regency_id]);
        return $dataProvider;
    }
}
