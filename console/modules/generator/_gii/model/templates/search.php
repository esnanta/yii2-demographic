<?php

use yii\db\Schema;

$exact = [];
$text = [];
$dateRanges = [];
foreach ($fields as $name => $column) {
    if (in_array($column->type, [Schema::TYPE_DATE, Schema::TYPE_DATETIME, Schema::TYPE_TIMESTAMP], true)) {
        $dateRanges[$name] = $column->type !== Schema::TYPE_DATE;
    } elseif (!in_array($name, $primaryKeys, true) && in_array($column->type, [Schema::TYPE_TEXT, Schema::TYPE_STRING, Schema::TYPE_CHAR], true)) {
        $text[] = $name;
    } else {
        $exact[] = $name;
    }
}
echo "<?php\n";
?>

namespace <?= $searchNamespace ?>;

use <?= $modelNamespace ?>\<?= $class ?>;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class <?= $class ?>Search extends <?= $class . "\n" ?>
{
<?php foreach ($dateRanges as $name => $timestamp): ?>
    public mixed $<?= $name ?>_from = null;
    public mixed $<?= $name ?>_to = null;

<?php endforeach ?>
    public function scenarios(): array
    {
        return Model::scenarios();
    }

    public function rules(): array
    {
        return [
<?php foreach ($fields as $name => $column): ?>
<?php if (isset($dateRanges[$name])): ?>
            ...DateRange::rules(<?= var_export($name, true) ?>),
<?php continue; endif; ?>
<?php $validator = match ($column->type) {
    Schema::TYPE_INTEGER, Schema::TYPE_BIGINT, Schema::TYPE_TINYINT, Schema::TYPE_SMALLINT => 'integer',
    Schema::TYPE_DOUBLE, Schema::TYPE_DECIMAL, Schema::TYPE_FLOAT => 'number',
    Schema::TYPE_BOOLEAN => 'boolean',
    default => 'string',
}; ?>
            [<?= var_export($name, true) ?>, '<?= $validator ?>'],
<?php endforeach ?>
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = <?= $class ?>::find();
        $provider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'attributes' => [<?= implode(', ', array_map(static fn (string $name): string => var_export($name, true), array_keys($fields))) ?>],
                'defaultOrder' => [<?= implode(', ', array_map(static fn (string $key): string => var_export($key, true) . ' => SORT_ASC', $primaryKeys)) ?>],
            ],
        ]);
        if (!$this->load($params)) {
            return $provider;
        }
        if (!$this->validate()) {
            $query->andWhere('0=1');
            return $provider;
        }

<?php foreach ($exact as $name): ?>
        $query->andFilterWhere([<?= var_export($name, true) ?> => $this-><?= $name ?>]);
<?php endforeach ?>
<?php foreach ($text as $name): ?>
        $query->andFilterWhere(['like', <?= var_export($name, true) ?>, $this-><?= $name ?>]);
<?php endforeach ?>
<?php foreach ($dateRanges as $name => $timestamp): ?>
        DateRange::apply($query, <?= var_export($name, true) ?>, $this-><?= $name ?>_from, $this-><?= $name ?>_to, <?= var_export($timestamp, true) ?>, <?= var_export($timeZone, true) ?>);
<?php endforeach ?>
        return $provider;
    }
}
