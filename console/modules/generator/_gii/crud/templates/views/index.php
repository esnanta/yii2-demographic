<?php

use console\modules\generator\_gii\crud\Generator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/** @var Generator $generator */

$permission = $generator->permissionPrefix();
$versioned = $generator->versionField !== null;
$title = Inflector::pluralize(Inflector::camel2words(StringHelper::basename($generator->modelClass)));
$attributes = $generator->getGridColumnNames();
$hasAdvancedSearch = $generator->getAdvancedSearchColumns() !== [];
$withOptions = $generator->getReferences() !== [];
$advancedUsesOptions = $generator->getOptionsAttributes($generator->getAdvancedSearchColumns()) !== [];

echo "<?php\n";
?>

use <?= $versioned ? 'common\widgets\ActionColumn' : 'yii\grid\ActionColumn' ?>;
<?php if ($generator->usesSelect2($attributes)): ?>
use kartik\select2\Select2;
<?php endif; ?>
<?php if ($versioned): ?>
use rmrevin\yii\fontawesome\FAS;
<?php endif; ?>
use yii\grid\GridView;
use yii\grid\SerialColumn;
use yii\helpers\Html;
<?php if ($generator->usesAjax($attributes)): ?>
use yii\helpers\Url;
<?php endif; ?>

/**
 * @var yii\web\View $this
 * @var <?= $generator->searchModelClass ?> $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
<?php if ($withOptions): ?>
 * @var array $options
<?php endif; ?>
 */

$this->title = <?= $generator->generateString($title) ?>;
$this->params['breadcrumbs'][] = $this->title;
<?= "?>\n" ?>

<div class="<?= $generator->getControllerID() ?>-index">
    <div class="card">
        <div class="card-header">
            <?= "<?php if (Yii::\$app->user->can('$permission.create')): ?>\n" ?>
                <?= "<?= Html::a(" . ($versioned ? "FAS::icon('plus') . ' ' . " : '') . $generator->generateModelActionLabel('Add New {modelClass}') . ", ['create'], [\n" ?>
                    'class' => 'btn btn-success',
                ]) <?= "?>\n" ?>
            <?= '<?php endif; ?>' . "\n" ?>
            <?= '<?= Html::a(Yii::t(\'backend\', \'Reset\'), [\'index\'], [\'class\' => \'btn btn-secondary\']) ?>' . "\n" ?>
        </div>

        <div class="card-body p-0">
<?php if ($hasAdvancedSearch): ?>
            <?= "<?= \$this->render('_search', ['model' => \$searchModel"
                . ($advancedUsesOptions ? ", 'options' => \$options" : '') . "]) ?>\n" ?>
<?php endif; ?>
            <?= '<?= Html::errorSummary($searchModel, [\'class\' => \'error-summary m-3\']) ?>' . "\n" ?>
            <?= '<?= GridView::widget([' . "\n" ?>
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"p-2\"><?= $versioned ? '' : '{summary}' ?>{pager}</div>",
                'options' => ['class' => 'grid-view'],
                'tableOptions' => ['class' => 'table table-striped table-bordered table-sm'],
                'columns' => [
                    ['class' => SerialColumn::class],
<?php foreach ($attributes as $name): ?>
<?php
    $value = $generator->valueExpression($name);
    $filter = $generator->gridFilterCode($name);
    $format = $generator->generateColumnFormat($generator->getTableSchema()->columns[$name]);
    if ($value === null && $filter === null && is_string($format)) {
        echo '                    ' . var_export($name . ($format === 'text' ? '' : ":$format"), true) . ",\n";
        continue;
    }
?>
                    [
                        'attribute' => '<?= $name ?>',
<?php if ($value !== null): ?>
                        'value' => static fn (<?= '\\' . $generator->modelClass ?> $model) => <?= $value ?>,
<?php elseif (is_array($format)): ?>
                        'format' => ['<?= $format[0] ?>', <?= $format[1] ?>],
<?php elseif ($format !== 'text'): ?>
                        'format' => '<?= $format ?>',
<?php endif; ?>
<?php if ($filter !== null): ?>
                        'filter' => <?= str_replace("\n", "\n                        ", $filter) ?>,
<?php endif; ?>
                    ],
<?php endforeach; ?>
                    [
                        'class' => ActionColumn::class,
                        'template' => <?= var_export($generator->disableDelete ? '{view} {update}' : '{view} {update} {delete}', true) ?>,
                        'contentOptions' => ['class' => 'text-nowrap'],
<?php if (!$versioned): ?>
                        'urlCreator' => static fn ($action, $model) => \yii\helpers\Url::to([$action, <?= $generator->generateUrlParams() ?>]),
<?php endif; ?>
<?php if ($versioned && !$generator->disableDelete): ?>
                        'buttons' => [
                            'delete' => static fn ($url, $model) => Html::a(FAS::icon('trash'), $url, [
                                'title' => Yii::t('yii', 'Delete'),
                                'class' => 'btn btn-danger btn-xs',
                                'data-method' => 'post',
                                'data-confirm' => Yii::t('yii', 'Are you sure you want to delete this item?'),
                                'data-params' => [<?= var_export($generator->versionField, true) ?> => $model->getAttribute(<?= var_export($generator->lockAttribute, true) ?>)],
                            ]),
                        ],
<?php endif; ?>
                        'visibleButtons' => [
<?php foreach ($generator->disableDelete ? ['view', 'update'] : ['view', 'update', 'delete'] as $action): ?>
                            '<?= $action ?>' => static fn ($model): bool => Yii::$app->user->can('<?= "$permission.$action" ?>', ['model' => $model]),
<?php endforeach; ?>
                        ],
                    ],
                ],
            ]) <?= "?>\n" ?>
        </div>
<?php if ($versioned): ?>
        <div class="card-footer">
            <?= '<?= getDataProviderSummary($dataProvider) ?>' . "\n" ?>
        </div>
<?php endif; ?>
    </div>
</div>
