<?php

use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/**
 * @var yii\web\View $this
 * @var yii\gii\generators\crud\Generator $generator
 */

$urlParams = $generator->generateUrlParams();
$nameAttribute = $generator->getNameAttribute();
$permission = lcfirst(StringHelper::basename($generator->modelClass));

$buildGridColumn = static function (string $name, string $format = 'text') use ($generator): string {
    $normalized = strtolower($name);
    $isIdColumn = $normalized === 'id';
    $isForeignKey = substr($normalized, -3) === '_id';
    $isDateColumn = strpos($normalized, '_at') !== false || strpos($normalized, 'date') !== false;
    $isWrapColumn = preg_match('/(title|name|description|username|url|slug|address)/', $normalized) === 1
        || in_array($format, ['ntext', 'text', 'url'], true);

    $width = null;
    if ($isIdColumn) {
        $width = 8;
    } elseif ($isForeignKey) {
        $width = 12;
    } elseif ($isDateColumn) {
        $width = 12;
    } elseif (in_array($normalized, ['status', 'sequence', 'is_active', 'is_visible', 'is_primary'], true)) {
        $width = 10;
    } elseif ($isWrapColumn) {
        $width = 25;
    }

    $contentStyle = ($isDateColumn || $isIdColumn || $isForeignKey) && !$isWrapColumn
        ? 'white-space: nowrap;'
        : 'white-space: normal; word-break: break-word;';

    $result = "[\n";
    $result .= "    'attribute' => '{$name}',\n";

    $value = $generator->valueExpression($name);
    if ($value !== null) {
        $result .= "    'value' => static fn (\$model) => {$value},\n";
    }
    if ($format !== 'text' && $value === null) {
        $result .= "    'format' => '{$format}',\n";
    }

    if ($width !== null) {
        $result .= "    'options' => ['style' => 'min-width: {$width}ch'],\n";
    }

    $result .= "    'contentOptions' => ['style' => '{$contentStyle}'],\n";
    $result .= '],';

    return $result;
};

echo "<?php\n";
?>

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use <?php echo $generator->indexWidgetType === 'grid' ? "yii\\grid\\GridView" : "yii\\widgets\\ListView" ?>;

/**
 * @var yii\web\View $this
<?php echo !empty($generator->searchModelClass) ? " * @var " . $generator->searchModelClass . " \$searchModel\n" : '' ?>
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = <?php echo $generator->generateString(Inflector::pluralize(Inflector::camel2words(StringHelper::basename($generator->modelClass)))) ?>;
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="<?php echo Inflector::camel2id(StringHelper::basename($generator->modelClass)) ?>-index">
    <div class="card">
        <div class="card-header">
            <?= "<?php if (Yii::\$app->user->can('{$permission}.create')): ?>" ?>
            <?php echo "<?php echo " ?>Html::a(FAS::icon('user-plus').' '.<?php echo $generator->generateString('Add New {modelClass}', ['modelClass' => Inflector::camel2words(StringHelper::basename($generator->modelClass))]) ?>, ['create'], ['class' => 'btn btn-success']); ?>
            <?= '<?php endif; ?>' ?>
        </div>

        <div class="card-body <?php echo $generator->indexWidgetType === 'grid'? 'p-0': '' ?>">
    <?php if (!empty($generator->searchModelClass)) : ?>
        <?php if ($generator->indexWidgetType === 'grid'): ?>
            <details class="p-3" <?php echo "<?php echo " ?>Yii::$app->request->get($searchModel->formName()) !== null ? 'open' : '' ?>>
                <summary><?php echo "<?php echo " ?>\yii\helpers\Html::encode(Yii::t('backend', 'Search')) ?></summary>
                <?php echo "<?php echo " ?>$this->render('_search', ['model' => $searchModel, 'options' => $options]); ?>
            </details>
        <?php else: ?>
            <?php echo "<?php echo " ?>$this->render('_search', ['model' => $searchModel, 'options' => $options]); ?>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($generator->indexWidgetType === 'grid') : ?>
        <?php echo "<?php echo " ?>GridView::widget([
                'layout' => "{items}\n<div class=\"p-2\">{pager}</div>",
                'options' => [
                    'class' => ['gridview', 'table-responsive'],
                ],
                'tableOptions' => [
                    'class' => ['table', 'table-striped', 'table-bordered', 'mb-0', 'table-sm'],
                    'style' => 'width: 100%; table-layout: auto;',
                ],
                'dataProvider' => $dataProvider,
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'options' => ['style' => 'width: 1%; white-space: nowrap;'],
                        'contentOptions' => ['style' => 'white-space: nowrap;'],
                    ],

                    <?php
                    foreach ($generator->getGridColumnNames() as $name) {
                        $column = $generator->getTableSchema()->columns[$name];
                        echo $buildGridColumn($name, $generator->generateColumnFormat($column)) . "\n                    ";
                    }
        ?>

                    [
                        'class' => \common\widgets\ActionColumn::class,
                        'buttons' => [
                            'delete' => static fn ($url, $model) => Html::a(
                                FAS::icon('trash', ['aria' => ['hidden' => true], 'class' => ['fa-fw']]),
                                $url,
                                [
                                    'class' => ['btn', 'btn-danger', 'btn-xs'],
                                    'title' => Yii::t('yii', 'Delete'),
                                    'aria-label' => Yii::t('yii', 'Delete'),
                                    'data-pjax' => '0',
                                    'data-method' => 'post',
                                    'data-confirm' => Yii::t('yii', 'Are you sure you want to delete this item?'),
                                    'data-params' => ['verlock' => $model->verlock],
                                ]
                            ),
                        ],
                        'visibleButtons' => [
<?php foreach (['view', 'update', 'delete'] as $action): ?>
                            '<?= $action ?>' => static fn ($model) => Yii::$app->user->can('<?= $permission . '.' . $action ?>', ['model' => $model]),
<?php endforeach; ?>
                        ],
                        'options' => ['style' => 'width: 1%; white-space: nowrap;'],
                        'contentOptions' => ['style' => 'white-space: nowrap;'],
                    ],
                ],
            ]); ?>
    <?php else: ?>
        <?php echo "<?php echo " ?>ListView::widget([
                'dataProvider' => $dataProvider,
                'itemOptions' => ['class' => 'item'],
                'itemView' => function ($model, $key, $index, $widget) {
                    return Html::a(Html::encode($model-><?php echo $nameAttribute ?>), ['view', <?php echo $urlParams ?>]);
                },
            ]) ?>
    <?php endif; ?>

        </div>
        <div class="card-footer">
            <?php echo "<?php echo " ?>getDataProviderSummary($dataProvider) ?>
        </div>
    </div>

</div>
