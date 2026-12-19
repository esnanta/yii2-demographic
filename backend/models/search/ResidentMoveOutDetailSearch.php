<?php

namespace backend\models\search;

use common\models\ResidentMoveOutDetail;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class ResidentMoveOutDetailSearch extends ResidentMoveOutDetail
{
    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public function rules(): array
    {
        return [
            ['id', 'integer'],
            ['resident_move_out_id', 'integer'],
            ['resident_id', 'integer'],
            ['ktp_valid_until', 'string'],
            ['family_member_id', 'integer'],
            ['notes', 'string'],
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = ResidentMoveOutDetail::find();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => ['id', 'resident_move_out_id', 'resident_id', 'ktp_valid_until', 'family_member_id', 'notes'],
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
        $query->andFilterWhere(['resident_move_out_id' => $this->resident_move_out_id]);
        $query->andFilterWhere(['resident_id' => $this->resident_id]);
        $query->andFilterWhere(['family_member_id' => $this->family_member_id]);
        $query->andFilterWhere(['like', 'ktp_valid_until', $this->ktp_valid_until]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $provider;
    }
}
