<?php
/**
 * This is the template for generating CRUD search class of the specified model.
 */

use yii\helpers\StringHelper;

/**
 * @var yii\web\View $this
 * @var yii\gii\generators\crud\Generator $generator
 */

$modelClass = StringHelper::basename($generator->modelClass);
$searchModelClass = StringHelper::basename($generator->searchModelClass);
if ($modelClass === $searchModelClass) {
    $modelAlias = $modelClass . 'Model';
}
$rules = $generator->generateSearchRules();
$labels = $generator->generateSearchLabels();
$searchAttributes = $generator->getSearchAttributes();
$searchConditions = $generator->generateSearchConditions();
$relations = $generator->getReferenceRelations();
$defaultOrder = [];
$columns = $generator->getTableSchema()->columns;
foreach (['min_amount', 'resident_name', 'family_register_number', 'death_date', 'marriage_date', 'title'] as $attribute) {
    if (isset($columns[$attribute])) {
        $defaultOrder[$attribute] = in_array($attribute, ['death_date', 'marriage_date'], true) ? 'SORT_DESC' : 'SORT_ASC';
        break;
    }
}
$model = new $generator->modelClass();
$modelName = StringHelper::basename($generator->modelClass);
if ($modelName === 'FamilyMember') {
    $defaultOrder = ['family_id' => 'SORT_ASC', 'start_date' => 'SORT_DESC'];
} elseif ($modelName === 'ResidentDisability') {
    $defaultOrder = ['resident_id' => 'SORT_ASC', 'disability_id' => 'SORT_ASC'];
}
foreach ($generator->modelClass::primaryKey() as $pk) {
    $defaultOrder[$pk] ??= in_array($modelName, ['Marriage', 'Deceased'], true) ? 'SORT_DESC' : 'SORT_ASC';
}
$readOnlySearchFields = array_values(array_intersect(
    ['marital_status', 'life_status'],
    array_diff($generator->getColumnNames(), $model->safeAttributes())
));
$orderCode = implode(', ', array_map(static fn ($key, $value) => var_export($key, true) . ' => ' . $value, array_keys($defaultOrder), array_values($defaultOrder)));

echo "<?php\n";
?>

namespace <?php echo StringHelper::dirname(ltrim($generator->searchModelClass, '\\')) ?>;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use <?php echo ltrim($generator->modelClass, '\\') . (isset($modelAlias) ? " as $modelAlias" : "") ?>;

/**
 * <?php echo $searchModelClass ?> represents the model behind the search form about `<?php echo $generator->modelClass ?>`.
 */
class <?php echo $searchModelClass ?> extends <?php echo isset($modelAlias) ? $modelAlias : $modelClass ?>

{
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
        return array_values(array_unique(array_merge(parent::safeAttributes(), <?= var_export($readOnlySearchFields, true) ?>)));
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
        $query = <?php echo isset($modelAlias) ? $modelAlias : $modelClass ?>::find()<?= $relations ? '->with(' . var_export($relations, true) . ')' : '' ?>;

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['defaultPageSize' => 20, 'pageSizeLimit' => [1, 100]],
            'sort' => ['defaultOrder' => [<?php echo $orderCode ?>]],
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
