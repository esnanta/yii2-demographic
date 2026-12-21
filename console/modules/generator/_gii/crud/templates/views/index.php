<?php

use console\modules\generator\_gii\crud\Generator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/** @var Generator $generator */

$permission = $generator->permissionPrefix();
$versioned = $generator->versionField !== null;
$title = Inflector::pluralize(Inflector::camel2words(StringHelper::basename($generator->modelClass)));
$attributes = $generator->getGridColumnNames();
$advanced = $generator->getAdvancedSearchColumns();
$advancedUsesOptions = array_intersect($advanced, $generator->getIndexOptionAttributes()) !== [];
$withOptions = $generator->getIndexOptionAttributes() !== [];
$scope = $generator->getControllerID() . '-index';
$actions = $generator->disableDelete ? ['view', 'update'] : ['view', 'update', 'delete'];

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
$this->registerCss(<<<'CSS'
.<?= $scope ?> .table th,
.<?= $scope ?> .table td,
.<?= $scope ?> .select2-container .select2-selection .select2-selection__rendered {
    white-space: normal;
    overflow-wrap: anywhere;
}
.<?= $scope ?> .table .form-control,
.<?= $scope ?> .select2-container {
    max-width: 100%;
}
.<?= $scope ?> .select2-container .select2-selection {
    height: auto;
}
CSS);
<?= "?>\n" ?>

<div class="<?= $scope ?>">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center">
            <?= "<?php if (Yii::\$app->user->can('$permission.create')): ?>\n" ?>
                <?= "<?= Html::a(" . ($versioned ? "FAS::icon('plus') . ' ' . " : '') . $generator->generateModelActionLabel('Add New {modelClass}') . ", ['create'], [\n" ?>
                    'class' => 'btn btn-success mr-2 my-1 text-wrap',
                ]) <?= "?>\n" ?>
            <?= '<?php endif; ?>' . "\n" ?>
            <?= '<?= Html::a(Yii::t(\'backend\', \'Reset\'), [\'index\'], [\'class\' => \'btn btn-secondary my-1 text-wrap\']) ?>' . "\n" ?>
        </div>

        <div class="card-body p-0">
<?php if ($advanced !== []): ?>
            <?= "<?= \$this->render('_search', ['model' => \$searchModel"
                . ($advancedUsesOptions ? ", 'options' => \$options" : '') . "]) ?>\n" ?>
<?php endif; ?>
            <?= '<?= Html::errorSummary($searchModel, [\'class\' => \'error-summary m-3\']) ?>' . "\n" ?>
            <?= '<?= GridView::widget([' . "\n" ?>
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "{items}\n<div class=\"p-2\">{pager}</div><?= $versioned ? '' : '\n<div class=\"card-footer\">{summary}</div>' ?>",
                'options' => ['class' => ['grid-view', 'w-100']],
                'tableOptions' => [
                    'class' => ['table', 'table-striped', 'table-bordered', 'table-sm', 'mb-0', 'w-100', 'text-wrap', 'text-break'],
                    'style' => 'table-layout: fixed;',
                ],
                'columns' => [
                    ['class' => SerialColumn::class, 'options' => ['style' => 'width: 6%;']],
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
                        'template' => <?= var_export(implode(' ', array_map(static fn (string $action): string => '{' . $action . '}', $actions)), true) ?>,
                        'contentOptions' => ['class' => ['text-wrap', 'text-break']],
<?php if (!$versioned): ?>
                        'urlCreator' => static fn ($action, $model) => \yii\helpers\Url::to([$action, <?= $generator->generateUrlParams() ?>]),
                        'buttons' => [
<?php foreach (array_intersect_key(['view' => 'info', 'update' => 'warning', 'delete' => 'danger'], array_flip($actions)) as $action => $color): ?>
                            '<?= $action ?>' => static fn ($url) => Html::a(Yii::t('yii', '<?= ucfirst($action) ?>'), $url, [
                                'class' => 'btn btn-<?= $color ?> btn-sm text-wrap text-break mw-100 mb-1',
<?php if ($action === 'delete'): ?>
                                'data-method' => 'post',
                                'data-confirm' => Yii::t('yii', 'Are you sure you want to delete this item?'),
<?php endif; ?>
                            ]),
<?php endforeach; ?>
                        ],
<?php endif; ?>
<?php if ($versioned && !$generator->disableDelete): ?>
                        'buttons' => [
                            'delete' => static fn ($url, $model) => Html::a(FAS::icon('trash'), $url, [
                                'title' => Yii::t('yii', 'Delete'),
                                'class' => 'btn btn-danger btn-xs text-wrap text-break mw-100 mb-1',
                                'data-method' => 'post',
                                'data-confirm' => Yii::t('yii', 'Are you sure you want to delete this item?'),
                                'data-params' => [<?= var_export($generator->versionField, true) ?> => $model->getAttribute(<?= var_export($generator->lockAttribute, true) ?>)],
                            ]),
                        ],
<?php endif; ?>
                        'visibleButtons' => [
<?php foreach ($actions as $action): ?>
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
