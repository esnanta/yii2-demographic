<?php

use console\modules\generator\_gii\crud\Generator;

/** @var Generator $generator */

$advanced = $generator->getAdvancedSearchColumns();
$dateRanges = $generator->dateRangeColumns();
$fields = [];
foreach ($advanced as $attribute) {
    if (isset($dateRanges[$attribute])) {
        $fields[] = $attribute . '_from';
        $fields[] = $attribute . '_to';
    } else {
        $fields[] = $attribute;
    }
}
$fieldNames = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $fields));
$gridFields = implode(', ', array_map(static fn (string $name): string => var_export($name, true), $generator->getGridFilterColumns()));

echo "<?php\n";
?>

<?php if ($generator->usesSelect2($advanced)): ?>
use kartik\select2\Select2;
<?php endif; ?>
use <?= $generator->versionField !== null ? 'yii\bootstrap4\ActiveForm' : 'yii\widgets\ActiveForm' ?>;
use yii\helpers\Html;
<?php if ($generator->usesAjax($advanced)): ?>
use yii\helpers\Url;
<?php endif; ?>

/**
 * @var yii\web\View $this
 * @var <?= $generator->searchModelClass ?> $model
<?php if (array_intersect($advanced, $generator->getIndexOptionAttributes()) !== []): ?>
 * @var array $options
<?php endif; ?>
 */
<?php if ($fields === []): ?>
// Add advanced filters here when a resource needs fields beyond the GridView filter row.
<?php else: ?>

$advancedValues = $model->getAttributes([<?= $fieldNames ?>]);
$open = array_filter($advancedValues, static fn ($value): bool => $value !== null && $value !== '') !== [];
<?= "?>\n" ?>

<details class="p-3" <?= "<?= \$open ? 'open' : '' ?>" ?>>
    <summary><?= "<?= Html::encode(" . $generator->generateString('Advanced search') . ") ?>" ?></summary>

    <?= "<?php \$form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'mt-3']]); ?>\n" ?>
<?php if ($gridFields !== ''): ?>
    <?= "<?php foreach ([$gridFields] as \$attribute): ?>\n" ?>
        <?= '<?php if (is_scalar($model->$attribute) && $model->$attribute !== \'\'): ?>' . "\n" ?>
            <?= '<?= Html::activeHiddenInput($model, $attribute, [\'id\' => null]) ?>' . "\n" ?>
        <?= '<?php endif; ?>' . "\n" ?>
    <?= '<?php endforeach; ?>' . "\n" ?>
<?php endif; ?>
    <div class="row">
<?php foreach ($advanced as $attribute): ?>
<?php if (isset($dateRanges[$attribute])): ?>
<?php foreach (['from' => 'From', 'to' => 'To'] as $bound => $label): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <?= "<?= \$form->field(\$model, '{$attribute}_$bound')->input('date')->label(\n" ?>
                $model->getAttributeLabel('<?= $attribute ?>') . ' ' . <?= $generator->generateString($label) . "\n" ?>
            ) <?= "?>\n" ?>
        </div>
<?php endforeach; ?>
<?php else: ?>
        <div class="col-12 col-md-6 col-xl-4">
            <?= '<?= ' . str_replace("\n", "\n            ", $generator->generateActiveSearchField($attribute)) . " ?>\n" ?>
        </div>
<?php endif; ?>
<?php endforeach; ?>
    </div>
    <div class="d-flex flex-wrap align-items-center">
        <?= '<?= Html::submitButton(' . $generator->generateString('Search') . ", ['class' => 'btn btn-primary my-1 text-wrap']) ?>\n" ?>
    </div>
    <?= '<?php ActiveForm::end(); ?>' . "\n" ?>
</details>
<?php endif; ?>
