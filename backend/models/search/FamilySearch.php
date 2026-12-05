<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Family;

/**
 * FamilySearch represents the model behind the search form about `common\models\Family`.
 */
class FamilySearch extends Family
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['head_id'], 'integer', 'min' => 1],
            [['family_register_number'], 'string'],
            [['address'], 'string'],
            [['rt'], 'string'],
            [['rw'], 'string'],
            [['province_id'], 'integer', 'min' => 1],
            [['regency_id'], 'integer', 'min' => 1],
            [['district_id'], 'integer', 'min' => 1],
            [['village_id'], 'integer', 'min' => 1],
            [['postal_code'], 'string'],
            [['issued_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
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
        $query = Family::find()->with(array (
  0 => 'head',
  1 => 'province',
  2 => 'regency',
  3 => 'district',
  4 => 'village',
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
                'attributes' => ['id', 'head_id', 'family_register_number', 'address', 'rt', 'rw', 'province_id', 'regency_id', 'district_id', 'village_id', 'postal_code', 'issued_date', 'notes'],
                'defaultOrder' => ['family_register_number' => SORT_ASC, 'id' => SORT_ASC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['head_id' => $this->head_id]);
        $query->andFilterWhere(['like', 'family_register_number', $this->family_register_number]);
        $query->andFilterWhere(['like', 'address', $this->address]);
        $query->andFilterWhere(['like', 'rt', $this->rt]);
        $query->andFilterWhere(['like', 'rw', $this->rw]);
        $query->andFilterWhere(['province_id' => $this->province_id]);
        $query->andFilterWhere(['regency_id' => $this->regency_id]);
        $query->andFilterWhere(['district_id' => $this->district_id]);
        $query->andFilterWhere(['village_id' => $this->village_id]);
        $query->andFilterWhere(['like', 'postal_code', $this->postal_code]);
        $query->andFilterWhere(['issued_date' => $this->issued_date]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
