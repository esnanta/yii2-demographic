<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Marriage;

/**
 * MarriageSearch represents the model behind the search form about `common\models\Marriage`.
 */
class MarriageSearch extends Marriage
{
    public $recordStage;
    public $partyType;

    public static function recordStages(): array
    {
        return [
            'proposal' => \Yii::t('common', 'Proposal recorded'),
            'engagement' => \Yii::t('common', 'Engagement recorded'),
            'confirmed' => \Yii::t('common', 'Legal marriage recorded'),
            'divorced' => \Yii::t('common', 'Divorce recorded'),
            'undated' => \Yii::t('common', 'No marriage or divorce date'),
        ];
    }

    public static function partyTypes(): array
    {
        return [
            'registered' => \Yii::t('common', 'Both parties linked to residents'),
            'external' => \Yii::t('common', 'External spouse'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['groom_id'], 'integer', 'min' => 1],
            [['bride_id'], 'integer', 'min' => 1],
            [['groom_name'], 'string'],
            [['bride_name'], 'string'],
            [['proposal_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['proposal_place'], 'string'],
            [['engagement_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['engagement_place'], 'string'],
            [['marriage_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['reception_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['reception_place'], 'string'],
            [['divorce_date'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            [['notes'], 'string'],
            ['recordStage', 'in', 'range' => array_keys(self::recordStages())],
            ['partyType', 'in', 'range' => array_keys(self::partyTypes())],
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
        $query = Marriage::find()->with(['groom', 'bride']);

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
                    'id', 'groom_id', 'bride_id', 'groom_name', 'bride_name', 'proposal_date',
                    'proposal_place', 'engagement_date', 'engagement_place', 'marriage_date',
                    'reception_date', 'reception_place', 'divorce_date', 'notes',
                ],
                'defaultOrder' => ['marriage_date' => SORT_DESC, 'id' => SORT_DESC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        switch ($this->recordStage) {
            case 'proposal':
                $query->andWhere(['not', ['proposal_date' => null]]);
                break;
            case 'engagement':
                $query->andWhere(['not', ['engagement_date' => null]]);
                break;
            case 'confirmed':
                $query->confirmed();
                break;
            case 'divorced':
                $query->divorced();
                break;
            case 'undated':
                $query->andWhere(['marriage_date' => null, 'divorce_date' => null]);
                break;
        }

        if ($this->partyType === 'registered') {
            $query->andWhere(['not', ['groom_id' => null]])
                ->andWhere(['not', ['bride_id' => null]]);
        } elseif ($this->partyType === 'external') {
            $query->andWhere(['or', ['groom_id' => null], ['bride_id' => null]]);
        }

        $query->andFilterWhere(['groom_id' => $this->groom_id]);
        $query->andFilterWhere(['bride_id' => $this->bride_id]);
        $query->andFilterWhere(['like', 'groom_name', $this->groom_name]);
        $query->andFilterWhere(['like', 'bride_name', $this->bride_name]);
        $query->andFilterWhere(['proposal_date' => $this->proposal_date]);
        $query->andFilterWhere(['like', 'proposal_place', $this->proposal_place]);
        $query->andFilterWhere(['engagement_date' => $this->engagement_date]);
        $query->andFilterWhere(['like', 'engagement_place', $this->engagement_place]);
        $query->andFilterWhere(['marriage_date' => $this->marriage_date]);
        $query->andFilterWhere(['reception_date' => $this->reception_date]);
        $query->andFilterWhere(['like', 'reception_place', $this->reception_place]);
        $query->andFilterWhere(['divorce_date' => $this->divorce_date]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
