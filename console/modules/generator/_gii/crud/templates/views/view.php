<?php

use console\modules\generator\_gii\crud\Generator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/** @var Generator $generator */

$urlParams = $generator->generateUrlParams();
$permission = $generator->permissionPrefix();
$title = Inflector::pluralize(Inflector::camel2words(StringHelper::basename($generator->modelClass)));

echo "<?php\n";
?>

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var <?= $generator->modelClass ?> $model
 */

$this->title = $model-><?= $generator->getNameAttribute() ?> ?? implode(', ', $model->getPrimaryKey(true));
$this->params['breadcrumbs'][] = ['label' => <?= $generator->generateString($title) ?>, 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
<?= "?>\n" ?>

<div class="<?= $generator->getControllerID() ?>-view">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center">
            <?= "<?php if (Yii::\$app->user->can('$permission.index')): ?>\n" ?>
                <?= '<?= Html::a(Yii::t(\'yii\', \'Back\'), [\'index\'], [\'class\' => \'btn btn-secondary mr-2 my-1\']) ?>' . "\n" ?>
            <?= '<?php endif; ?>' . "\n" ?>
            <?= "<?php if (Yii::\$app->user->can('$permission.update', ['model' => \$model])): ?>\n" ?>
                <?= "<?= Html::a(" . $generator->generateString('Update') . ", ['update', $urlParams], [" . "\n" ?>
                    'class' => 'btn btn-primary mr-2 my-1 text-wrap',
                ]) <?= "?>\n" ?>
            <?= '<?php endif; ?>' . "\n" ?>
<?php if (!$generator->disableDelete): ?>
            <?= "<?php if (Yii::\$app->user->can('$permission.delete', ['model' => \$model])): ?>\n" ?>
                <?= "<?= Html::beginForm(['delete', $urlParams], 'post', ['class' => 'd-inline-flex my-1']) ?>\n" ?>
<?php if ($generator->versionField !== null): ?>
                <?= '<?= Html::hiddenInput(' . var_export($generator->versionField, true) . ', (string) $model->getAttribute(' . var_export($generator->lockAttribute, true) . ')) ?>' . "\n" ?>
<?php endif; ?>
                <?= '<?= Html::submitButton(' . $generator->generateString('Delete') . ", [\n" ?>
                    'class' => 'btn btn-danger text-wrap',
                    'data-confirm' => <?= $generator->generateString('Are you sure you want to delete this item?') ?>,
                ]) <?= "?>\n" ?>
                <?= '<?= Html::endForm() ?>' . "\n" ?>
            <?= '<?php endif; ?>' . "\n" ?>
<?php endif; ?>
        </div>
        <div class="card-body">
            <?= '<?= DetailView::widget([' . "\n" ?>
                'model' => $model,
                'options' => [
                    'class' => ['table', 'table-striped', 'table-bordered', 'detail-view', 'mb-0', 'w-100', 'text-wrap', 'text-break'],
                    'style' => 'width: 100%; table-layout: fixed; white-space: normal; overflow-wrap: anywhere;',
                ],
                'attributes' => [
<?php foreach ($generator->getDisplayColumnNames() as $attribute): ?>
<?php
    $value = $generator->valueExpression($attribute);
    $format = $generator->generateColumnFormat($generator->getTableSchema()->columns[$attribute]);
    if ($value === null && is_string($format)) {
        echo '                    ' . var_export($attribute . ($format === 'text' ? '' : ":$format"), true) . ",\n";
        continue;
    }
?>
                    [
                        'attribute' => '<?= $attribute ?>',
<?php if ($value !== null): ?>
                        'value' => <?= $value ?>,
<?php else: ?>
                        'format' => ['<?= $format[0] ?>', <?= $format[1] ?>],
<?php endif; ?>
                    ],
<?php endforeach; ?>
                ],
            ]) <?= "?>\n" ?>
        </div>
    </div>
</div>
