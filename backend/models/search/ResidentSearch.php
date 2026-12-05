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
    public const UNKNOWN_MARITAL_STATUS = 'unknown';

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
            [['birth_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['blood_type'], 'integer'],
            [['blood_type'], 'in', 'range' => array_keys(\common\helpers\BloodTypeHelper::getList())],
            [['religion_id'], 'integer', 'min' => 1],
            [['education_id'], 'integer', 'min' => 1],
            [['occupation_id'], 'integer', 'min' => 1],
            [['income_id'], 'integer', 'min' => 1],
            [['marital_status'], 'in', 'range' => array_merge(array_keys(\common\helpers\MaritalStatusHelper::getList()), [self::UNKNOWN_MARITAL_STATUS])],
            [['life_status'], 'integer'],
            [['life_status'], 'in', 'range' => array_keys(\common\helpers\LifeStatusHelper::getList())],
            [['nationality_id'], 'integer', 'min' => 1],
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
    public function search(array $params, string $visibility = 'active'): ActiveDataProvider
    {
        $query = Resident::find()->with(['religion', 'education', 'occupation', 'income', 'nationality']);

        if ($visibility === 'deleted') {
            $query->deleted();
        } elseif ($visibility === 'all') {
            $query->withDeleted();
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['defaultPageSize' => 20, 'pageSizeLimit' => [1, 100]],
            'sort' => [
                'attributes' => [
                    'id', 'identity_number', 'resident_name', 'sex_code', 'birth_place', 'birth_date',
                    'blood_type', 'religion_id', 'education_id', 'occupation_id', 'income_id',
                    'marital_status', 'life_status', 'nationality_id', 'passport_number',
                    'stay_permit_number', 'father_name', 'mother_name', 'notes',
                ],
                'defaultOrder' => ['resident_name' => SORT_ASC, 'id' => SORT_ASC],
            ],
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
        if ($this->marital_status === self::UNKNOWN_MARITAL_STATUS) {
            $query->byMaritalStatus(null);
        } else {
            $query->andFilterWhere(['marital_status' => $this->marital_status]);
        }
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
