<?php

namespace backend\models\search;

use common\models\ResidentMoveOut;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class ResidentMoveOutSearch extends ResidentMoveOut
{
    public mixed $issued_date_from = null;
    public mixed $issued_date_to = null;

    public mixed $move_date_from = null;
    public mixed $move_date_to = null;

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
            ...DateRange::rules('move_date'),
            ['applicant_id', 'integer'],
            ['move_reason', 'integer'],
            ['move_reason_other', 'string'],
            ['movement_kind', 'integer'],
            ['remaining_family_register_status', 'integer'],
            ['moving_family_register_status', 'integer'],
            ['destination_address', 'string'],
            ['destination_rt', 'string'],
            ['destination_rw', 'string'],
            ['destination_village_name', 'string'],
            ['destination_district_name', 'string'],
            ['destination_regency_name', 'string'],
            ['destination_province_name', 'string'],
            ['destination_postal_code', 'string'],
            ['destination_phone', 'string'],
            ['notes', 'string'],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = ResidentMoveOut::find();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => ['id', 'movement_scope', 'document_number', 'issued_date', 'move_date', 'applicant_id', 'move_reason', 'move_reason_other', 'movement_kind', 'remaining_family_register_status', 'moving_family_register_status', 'destination_address', 'destination_rt', 'destination_rw', 'destination_village_name', 'destination_district_name', 'destination_regency_name', 'destination_province_name', 'destination_postal_code', 'destination_phone', 'notes'],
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
        $query->andFilterWhere(['applicant_id' => $this->applicant_id]);
        $query->andFilterWhere(['move_reason' => $this->move_reason]);
        $query->andFilterWhere(['movement_kind' => $this->movement_kind]);
        $query->andFilterWhere(['remaining_family_register_status' => $this->remaining_family_register_status]);
        $query->andFilterWhere(['moving_family_register_status' => $this->moving_family_register_status]);
        $query->andFilterWhere(['like', 'document_number', $this->document_number]);
        $query->andFilterWhere(['like', 'move_reason_other', $this->move_reason_other]);
        $query->andFilterWhere(['like', 'destination_address', $this->destination_address]);
        $query->andFilterWhere(['like', 'destination_rt', $this->destination_rt]);
        $query->andFilterWhere(['like', 'destination_rw', $this->destination_rw]);
        $query->andFilterWhere(['like', 'destination_village_name', $this->destination_village_name]);
        $query->andFilterWhere(['like', 'destination_district_name', $this->destination_district_name]);
        $query->andFilterWhere(['like', 'destination_regency_name', $this->destination_regency_name]);
        $query->andFilterWhere(['like', 'destination_province_name', $this->destination_province_name]);
        $query->andFilterWhere(['like', 'destination_postal_code', $this->destination_postal_code]);
        $query->andFilterWhere(['like', 'destination_phone', $this->destination_phone]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        DateRange::apply($query, 'issued_date', $this->issued_date_from, $this->issued_date_to, false, 'Asia/Jakarta');
        DateRange::apply($query, 'move_date', $this->move_date_from, $this->move_date_to, false, 'Asia/Jakarta');
        return $provider;
    }
}
