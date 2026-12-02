<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Resident;

/**
 * ResidentSearch represents the model behind the search form about `common\models\Resident`.
 */
class ResidentSearch extends Resident
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['identity_number'], 'string'],
            [['resident_name'], 'string'],
            [['sex_code'], 'integer'],
            [['sex_code'], 'in', 'range' => array_keys(\common\helpers\SexCodeHelper::getList())],
            [['birth_place'], 'string'],
            [['birth_date'], 'string'],
            [['blood_type'], 'integer'],
            [['blood_type'], 'in', 'range' => array_keys(\common\helpers\BloodTypeHelper::getList())],
            [['religion_id'], 'integer'],
            [['education_id'], 'integer'],
            [['occupation_id'], 'integer'],
            [['income_id'], 'integer'],
            [['marital_status'], 'integer'],
            [['marital_status'], 'in', 'range' => array_keys(\common\helpers\MaritalStatusHelper::getList())],
            [['life_status'], 'integer'],
            [['life_status'], 'in', 'range' => array_keys(\common\helpers\LifeStatusHelper::getList())],
            [['nationality_id'], 'integer'],
            [['passport_number'], 'string'],
            [['stay_permit_number'], 'string'],
            [['father_name'], 'string'],
            [['mother_name'], 'string'],
            [['notes'], 'string'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function safeAttributes(): array
    {
        // Status fields are read-only on Resident but may be used as search filters.
        return array_merge(parent::safeAttributes(), ['marital_status', 'life_status']);
    }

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
        $query = Resident::find()->with(array (
  0 => 'religion',
  1 => 'education',
  2 => 'occupation',
  3 => 'nationality',
));

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['like', 'identity_number', $this->identity_number]);
        $query->andFilterWhere(['like', 'resident_name', $this->resident_name]);
        $query->andFilterWhere(['sex_code' => $this->sex_code]);
        $query->andFilterWhere(['like', 'birth_place', $this->birth_place]);
        $query->andFilterWhere(['birth_date' => $this->birth_date]);
        $query->andFilterWhere(['blood_type' => $this->blood_type]);
        $query->andFilterWhere(['religion_id' => $this->religion_id]);
        $query->andFilterWhere(['education_id' => $this->education_id]);
        $query->andFilterWhere(['occupation_id' => $this->occupation_id]);
        $query->andFilterWhere(['income_id' => $this->income_id]);
        $query->andFilterWhere(['marital_status' => $this->marital_status]);
        $query->andFilterWhere(['life_status' => $this->life_status]);
        $query->andFilterWhere(['nationality_id' => $this->nationality_id]);
        $query->andFilterWhere(['like', 'passport_number', $this->passport_number]);
        $query->andFilterWhere(['like', 'stay_permit_number', $this->stay_permit_number]);
        $query->andFilterWhere(['like', 'father_name', $this->father_name]);
        $query->andFilterWhere(['like', 'mother_name', $this->mother_name]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
