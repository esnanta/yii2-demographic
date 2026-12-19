<?php

namespace backend\models\search;

use common\models\Birth;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class BirthSearch extends Birth
{
    public mixed $issued_date_from = null;
    public mixed $issued_date_to = null;

    public mixed $mother_birth_date_from = null;
    public mixed $mother_birth_date_to = null;

    public mixed $father_birth_date_from = null;
    public mixed $father_birth_date_to = null;

    public mixed $informant_birth_date_from = null;
    public mixed $informant_birth_date_to = null;

    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public function rules(): array
    {
        return [
            ['id', 'integer'],
            ['document_number', 'string'],
            ...DateRange::rules('issued_date'),
            ['family_id', 'integer'],
            ['head_of_family_name', 'string'],
            ['resident_id', 'integer'],
            ['family_member_id', 'integer'],
            ['birth_time', 'string'],
            ['birth_type', 'integer'],
            ['birth_weight', 'number'],
            ['birth_length', 'number'],
            ['birth_order', 'integer'],
            ['mother_id', 'integer'],
            ['mother_name', 'string'],
            ['mother_identity_number', 'string'],
            ...DateRange::rules('mother_birth_date'),
            ['mother_occupation', 'string'],
            ['mother_address', 'string'],
            ['father_id', 'integer'],
            ['father_name', 'string'],
            ['father_identity_number', 'string'],
            ...DateRange::rules('father_birth_date'),
            ['father_occupation', 'string'],
            ['father_address', 'string'],
            ['informant_id', 'integer'],
            ['informant_name', 'string'],
            ['informant_identity_number', 'string'],
            ...DateRange::rules('informant_birth_date'),
            ['informant_occupation', 'string'],
            ['informant_address', 'string'],
            ['notes', 'string'],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = Birth::find();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => ['id', 'document_number', 'issued_date', 'family_id', 'head_of_family_name', 'resident_id', 'family_member_id', 'birth_time', 'birth_type', 'birth_weight', 'birth_length', 'birth_order', 'mother_id', 'mother_name', 'mother_identity_number', 'mother_birth_date', 'mother_occupation', 'mother_address', 'father_id', 'father_name', 'father_identity_number', 'father_birth_date', 'father_occupation', 'father_address', 'informant_id', 'informant_name', 'informant_identity_number', 'informant_birth_date', 'informant_occupation', 'informant_address', 'notes'],
                'defaultOrder' => ['id' => SORT_ASC],
            ],
        ]);
        if (!$this->load($params)) {
            return $provider;
        }
        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $provider;
        }

        $query->andFilterWhere(['id' => $this->id]);
        $query->andFilterWhere(['family_id' => $this->family_id]);
        $query->andFilterWhere(['resident_id' => $this->resident_id]);
        $query->andFilterWhere(['family_member_id' => $this->family_member_id]);
        $query->andFilterWhere(['birth_time' => $this->birth_time]);
        $query->andFilterWhere(['birth_type' => $this->birth_type]);
        $query->andFilterWhere(['birth_weight' => $this->birth_weight]);
        $query->andFilterWhere(['birth_length' => $this->birth_length]);
        $query->andFilterWhere(['birth_order' => $this->birth_order]);
        $query->andFilterWhere(['mother_id' => $this->mother_id]);
        $query->andFilterWhere(['father_id' => $this->father_id]);
        $query->andFilterWhere(['informant_id' => $this->informant_id]);
        $query->andFilterWhere(['like', 'document_number', $this->document_number]);
        $query->andFilterWhere(['like', 'head_of_family_name', $this->head_of_family_name]);
        $query->andFilterWhere(['like', 'mother_name', $this->mother_name]);
        $query->andFilterWhere(['like', 'mother_identity_number', $this->mother_identity_number]);
        $query->andFilterWhere(['like', 'mother_occupation', $this->mother_occupation]);
        $query->andFilterWhere(['like', 'mother_address', $this->mother_address]);
        $query->andFilterWhere(['like', 'father_name', $this->father_name]);
        $query->andFilterWhere(['like', 'father_identity_number', $this->father_identity_number]);
        $query->andFilterWhere(['like', 'father_occupation', $this->father_occupation]);
        $query->andFilterWhere(['like', 'father_address', $this->father_address]);
        $query->andFilterWhere(['like', 'informant_name', $this->informant_name]);
        $query->andFilterWhere(['like', 'informant_identity_number', $this->informant_identity_number]);
        $query->andFilterWhere(['like', 'informant_occupation', $this->informant_occupation]);
        $query->andFilterWhere(['like', 'informant_address', $this->informant_address]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        DateRange::apply($query, 'issued_date', $this->issued_date_from, $this->issued_date_to, false, 'Asia/Jakarta');
        DateRange::apply($query, 'mother_birth_date', $this->mother_birth_date_from, $this->mother_birth_date_to, false, 'Asia/Jakarta');
        DateRange::apply($query, 'father_birth_date', $this->father_birth_date_from, $this->father_birth_date_to, false, 'Asia/Jakarta');
        DateRange::apply($query, 'informant_birth_date', $this->informant_birth_date_from, $this->informant_birth_date_to, false, 'Asia/Jakarta');
        return $provider;
    }
}
