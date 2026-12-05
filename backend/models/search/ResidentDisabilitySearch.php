<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\ResidentDisability;

/**
 * ResidentDisabilitySearch represents the model behind the search form about `common\models\ResidentDisability`.
 */
class ResidentDisabilitySearch extends ResidentDisability
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['resident_id'], 'integer', 'min' => 1],
            [['disability_id'], 'integer', 'min' => 1],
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
    public function search(array $params, string $visibility = 'active'): ActiveDataProvider
    {
        $query = ResidentDisability::find()->with(['resident', 'disability']);

        if ($visibility === 'deleted') {
            $query->deleted();
        } elseif ($visibility === 'all') {
            $query->withDeleted();
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['defaultPageSize' => 20, 'pageSizeLimit' => [1, 100]],
            'sort' => [
                'attributes' => ['id', 'resident_id', 'disability_id', 'notes'],
                'defaultOrder' => ['resident_id' => SORT_ASC, 'disability_id' => SORT_ASC, 'id' => SORT_ASC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['resident_id' => $this->resident_id]);
        $query->andFilterWhere(['disability_id' => $this->disability_id]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
