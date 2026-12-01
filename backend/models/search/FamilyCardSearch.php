<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\FamilyCard;

/**
 * FamilyCardSearch represents the model behind the search form about `common\models\FamilyCard`.
 */
class FamilyCardSearch extends FamilyCard
{
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['family_id'], 'integer'],
            [['family_card_number'], 'string'],
            [['issued_date'], 'string'],
            [['document_path'], 'string'],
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
    public function search(array $params): ActiveDataProvider
    {
        $query = FamilyCard::find()->with(array (
  0 => 'family',
));

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        $query->andFilterWhere(['family_id' => $this->family_id]);
        $query->andFilterWhere(['like', 'family_card_number', $this->family_card_number]);
        $query->andFilterWhere(['issued_date' => $this->issued_date]);
        $query->andFilterWhere(['like', 'document_path', $this->document_path]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
