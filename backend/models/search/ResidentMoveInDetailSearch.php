<?php

namespace backend\models\search;

use common\models\ResidentMoveInDetail;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class ResidentMoveInDetailSearch extends ResidentMoveInDetail
{
    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public function rules(): array
    {
        return [
            ['id', 'integer'],
            ['resident_move_in_id', 'integer'],
            ['identity_number', 'string'],
            ['resident_name', 'string'],
            ['family_relationship', 'integer'],
            ['ktp_valid_until', 'string'],
            ['is_new_resident', 'integer'],
            ['family_member_id', 'integer'],
            ['notes', 'string'],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = ResidentMoveInDetail::find();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => ['id', 'resident_move_in_id', 'identity_number', 'resident_name', 'family_relationship', 'ktp_valid_until', 'is_new_resident', 'family_member_id', 'notes'],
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
        $query->andFilterWhere(['resident_move_in_id' => $this->resident_move_in_id]);
        $query->andFilterWhere(['family_relationship' => $this->family_relationship]);
        $query->andFilterWhere(['is_new_resident' => $this->is_new_resident]);
        $query->andFilterWhere(['family_member_id' => $this->family_member_id]);
        $query->andFilterWhere(['like', 'identity_number', $this->identity_number]);
        $query->andFilterWhere(['like', 'resident_name', $this->resident_name]);
        $query->andFilterWhere(['like', 'ktp_valid_until', $this->ktp_valid_until]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $provider;
    }
}
