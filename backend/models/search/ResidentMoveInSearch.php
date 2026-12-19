<?php

namespace backend\models\search;

use common\models\ResidentMoveIn;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class ResidentMoveInSearch extends ResidentMoveIn
{
    public mixed $issued_date_from = null;
    public mixed $issued_date_to = null;

    public mixed $arrival_date_from = null;
    public mixed $arrival_date_to = null;

    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public function rules(): array
    {
        return [
            ['id', 'integer'],
            ['movement_scope', 'integer'],
            ['document_number', 'string'],
            ...DateRange::rules('issued_date'),
            ...DateRange::rules('arrival_date'),
            ['applicant_identity_number', 'string'],
            ['applicant_name', 'string'],
            ['origin_family_register_number', 'string'],
            ['origin_head_name', 'string'],
            ['origin_address', 'string'],
            ['origin_rt', 'string'],
            ['origin_rw', 'string'],
            ['origin_village_name', 'string'],
            ['origin_district_name', 'string'],
            ['origin_regency_name', 'string'],
            ['origin_province_name', 'string'],
            ['origin_postal_code', 'string'],
            ['origin_phone', 'string'],
            ['destination_family_register_status', 'integer'],
            ['destination_family_id', 'integer'],
            ['destination_family_register_number', 'string'],
            ['destination_head_identity_number', 'string'],
            ['destination_head_name', 'string'],
            ['destination_address', 'string'],
            ['destination_rt', 'string'],
            ['destination_rw', 'string'],
            ['destination_village_id', 'integer'],
            ['notes', 'string'],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = ResidentMoveIn::find();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => ['id', 'movement_scope', 'document_number', 'issued_date', 'arrival_date', 'applicant_identity_number', 'applicant_name', 'origin_family_register_number', 'origin_head_name', 'origin_address', 'origin_rt', 'origin_rw', 'origin_village_name', 'origin_district_name', 'origin_regency_name', 'origin_province_name', 'origin_postal_code', 'origin_phone', 'destination_family_register_status', 'destination_family_id', 'destination_family_register_number', 'destination_head_identity_number', 'destination_head_name', 'destination_address', 'destination_rt', 'destination_rw', 'destination_village_id', 'notes'],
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
        $query->andFilterWhere(['movement_scope' => $this->movement_scope]);
        $query->andFilterWhere(['destination_family_register_status' => $this->destination_family_register_status]);
        $query->andFilterWhere(['destination_family_id' => $this->destination_family_id]);
        $query->andFilterWhere(['destination_village_id' => $this->destination_village_id]);
        $query->andFilterWhere(['like', 'document_number', $this->document_number]);
        $query->andFilterWhere(['like', 'applicant_identity_number', $this->applicant_identity_number]);
        $query->andFilterWhere(['like', 'applicant_name', $this->applicant_name]);
        $query->andFilterWhere(['like', 'origin_family_register_number', $this->origin_family_register_number]);
        $query->andFilterWhere(['like', 'origin_head_name', $this->origin_head_name]);
        $query->andFilterWhere(['like', 'origin_address', $this->origin_address]);
        $query->andFilterWhere(['like', 'origin_rt', $this->origin_rt]);
        $query->andFilterWhere(['like', 'origin_rw', $this->origin_rw]);
        $query->andFilterWhere(['like', 'origin_village_name', $this->origin_village_name]);
        $query->andFilterWhere(['like', 'origin_district_name', $this->origin_district_name]);
        $query->andFilterWhere(['like', 'origin_regency_name', $this->origin_regency_name]);
        $query->andFilterWhere(['like', 'origin_province_name', $this->origin_province_name]);
        $query->andFilterWhere(['like', 'origin_postal_code', $this->origin_postal_code]);
        $query->andFilterWhere(['like', 'origin_phone', $this->origin_phone]);
        $query->andFilterWhere(['like', 'destination_family_register_number', $this->destination_family_register_number]);
        $query->andFilterWhere(['like', 'destination_head_identity_number', $this->destination_head_identity_number]);
        $query->andFilterWhere(['like', 'destination_head_name', $this->destination_head_name]);
        $query->andFilterWhere(['like', 'destination_address', $this->destination_address]);
        $query->andFilterWhere(['like', 'destination_rt', $this->destination_rt]);
        $query->andFilterWhere(['like', 'destination_rw', $this->destination_rw]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        DateRange::apply($query, 'issued_date', $this->issued_date_from, $this->issued_date_to, false, 'Asia/Jakarta');
        DateRange::apply($query, 'arrival_date', $this->arrival_date_from, $this->arrival_date_to, false, 'Asia/Jakarta');
        return $provider;
    }
}
