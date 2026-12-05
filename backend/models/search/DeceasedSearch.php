<?php

namespace backend\models\search;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Deceased;

/**
 * DeceasedSearch represents the model behind the search form about `common\models\Deceased`.
 */
class DeceasedSearch extends Deceased
{
    public $deathFrom;
    public $deathTo;
    public $burialInformation;

    public static function burialOptions(): array
    {
        return [
            'dated' => \Yii::t('common', 'Burial date recorded'),
            'undated' => \Yii::t('common', 'Burial date not recorded'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['resident_id'], 'integer', 'min' => 1],
            [['death_date', 'burial_date', 'deathFrom', 'deathTo'], 'date', 'format' => 'php:Y-m-d', 'strictDateFormat' => true],
            ['deathTo', 'compare', 'compareAttribute' => 'deathFrom', 'operator' => '>=', 'type' => 'string', 'when' => static fn ($model) => !empty($model->deathFrom) && !$model->hasErrors('deathFrom')],
            ['burialInformation', 'in', 'range' => array_keys(self::burialOptions())],
            [['burial_place'], 'string'],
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
        $query = Deceased::find()->with(['resident']);

        if ($visibility === 'deleted') {
            $query->deleted();
        } elseif ($visibility === 'all') {
            $query->withDeleted();
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['defaultPageSize' => 20, 'pageSizeLimit' => [1, 100]],
            'sort' => [
                'attributes' => ['id', 'resident_id', 'death_date', 'burial_date', 'burial_place', 'notes'],
                'defaultOrder' => ['death_date' => SORT_DESC, 'id' => SORT_DESC],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        if (!empty($this->deathFrom) && !empty($this->deathTo)) {
            $query->byDeathPeriod($this->deathFrom, $this->deathTo);
        } else {
            $query->andFilterWhere(['>=', 'death_date', $this->deathFrom]);
            $query->andFilterWhere(['<=', 'death_date', $this->deathTo]);
        }
        if ($this->burialInformation === 'dated') {
            $query->andWhere(['not', ['burial_date' => null]]);
        } elseif ($this->burialInformation === 'undated') {
            $query->andWhere(['burial_date' => null]);
        }

        $query->andFilterWhere(['resident_id' => $this->resident_id]);
        $query->andFilterWhere(['death_date' => $this->death_date]);
        $query->andFilterWhere(['burial_date' => $this->burial_date]);
        $query->andFilterWhere(['like', 'burial_place', $this->burial_place]);
        $query->andFilterWhere(['like', 'notes', $this->notes]);
        return $dataProvider;
    }
}
