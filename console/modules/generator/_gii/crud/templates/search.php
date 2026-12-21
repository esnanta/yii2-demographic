<?php
/**
 * This is the template for generating CRUD search class of the specified model.
 */

use console\modules\generator\_gii\crud\Generator;
use yii\helpers\StringHelper;

/**
 * @var yii\web\View $this
 * @var Generator $generator
 */

$modelClass = StringHelper::basename($generator->modelClass);
$searchModelClass = StringHelper::basename($generator->searchModelClass);
if ($modelClass === $searchModelClass) {
    $modelAlias = $modelClass . 'Model';
}
$rules = $generator->generateSearchRules();
$dateRanges = $generator->dateRangeColumns();
$searchConditions = $generator->generateSearchConditions();
$relations = $generator->getGridRelations();
$relationCode = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $relations));
$model = new $generator->modelClass();
$defaultOrder = $generator->defaultOrder();
$sortAttributes = array_values(array_unique(array_merge($model::primaryKey(), $generator->getColumnNames())));
$searchFields = array_diff($generator->getColumnNames(), array_keys($dateRanges));
$readOnlySearchFields = array_values(array_diff($searchFields, $model->safeAttributes()));
$readOnlyCode = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $readOnlySearchFields));
$sortCode = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $sortAttributes));
$orderCode = implode(', ', array_map(static fn ($key, $value) => var_export($key, true) . ' => ' . $value, array_keys($defaultOrder), array_map(static fn ($direction) => $direction === SORT_DESC ? 'SORT_DESC' : 'SORT_ASC', array_values($defaultOrder))));

echo "<?php\n";
?>

namespace <?php echo StringHelper::dirname(ltrim($generator->searchModelClass, '\\')) ?>;

<?php if (str_contains(implode('', $rules), '=> Yii::')): ?>
use Yii;
<?php endif; ?>
use yii\base\Model;
use yii\data\ActiveDataProvider;
use <?php echo ltrim($generator->modelClass, '\\') . (isset($modelAlias) ? " as $modelAlias" : "") ?>;

/**
 * <?php echo $searchModelClass ?> represents the model behind the search form about `<?php echo $generator->modelClass ?>`.
 */
class <?= $searchModelClass ?> extends <?= ($modelAlias ?? $modelClass) . "\n" ?>
{
<?php foreach ($dateRanges as $name => $column): ?>
    public mixed $<?= $name ?>_from = null;
    public mixed $<?= $name ?>_to = null;

<?php endforeach; ?>
    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            <?php echo implode(",\n            ", $rules) ?>,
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

<?php if ($readOnlySearchFields): ?>
    public function safeAttributes(): array
    {
        // Allow read-only domain status fields as filters only.
        return array_values(array_unique(array_merge(parent::safeAttributes(), [<?= $readOnlyCode ?>])));
    }

<?php endif; ?>
    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search(array $params): ActiveDataProvider
    {
        $query = <?php echo isset($modelAlias) ? $modelAlias : $modelClass ?>::find()<?= $relations ? "->with([$relationCode])" : '' ?>;

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['defaultPageSize' => 20, 'pageSizeLimit' => [1, 100]],
            'sort' => [
                'attributes' => [<?= $sortCode ?>],
                'defaultOrder' => [<?php echo $orderCode ?>],
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $dataProvider;
        }

        <?php echo implode("\n        ", $searchConditions) ?>

        return $dataProvider;
    }
}
