<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Income;

/**
 * IncomeSearch represents the model behind the search form about `common\models\Income`.
 */
class IncomeSearch extends Income
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['title'], 'string'],
            [['description'], 'string'],
            [['min_amount'], 'integer', 'min' => 0, 'max' => PHP_INT_MAX],
            [['max_amount'], 'integer', 'min' => 0, 'max' => PHP_INT_MAX],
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
        $query = Income::find();
        if ($visibility === 'deleted') {
            $query->deleted();
        } elseif ($visibility === 'all') {
            $query->withDeleted();
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['defaultPageSize' => 20, 'pageSizeLimit' => [1, 100]],
            'sort' => [
                'attributes' => ['id', 'title', 'description', 'min_amount', 'max_amount'],
                'defaultOrder' => ['min_amount' => SORT_ASC, 'id' => SORT_ASC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['like', 'title', $this->title]);
        $query->andFilterWhere(['like', 'description', $this->description]);
        $query->andFilterWhere(['min_amount' => $this->min_amount]);
        $query->andFilterWhere(['max_amount' => $this->max_amount]);
        return $dataProvider;
    }
}
