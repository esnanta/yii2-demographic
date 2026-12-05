<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\IncomeSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 * @var string $visibility
 */

$this->title = Yii::t('backend', 'Incomes');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="income-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('income.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => Yii::t('backend', 'Income'),
]), ['create'], ['class' => 'btn btn-success']); ?>
            <?php endif; ?>        </div>

        <?php if (Yii::$app->user->can('income.viewDeleted')): ?>
            <div class="card-header">
                <?php foreach (['active' => 'Active records', 'deleted' => 'Deleted records', 'all' => 'All records'] as $scope => $label): ?>
                    <?= Html::a(Yii::t('common', $label), ['index', 'visibility' => $scope], [
                        'class' => 'btn ' . ($visibility === $scope ? 'btn-primary' : 'btn-outline-secondary'),
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="card-body p-0">
            <?php // echo $this->render('_search', ['model' => $searchModel, 'options' => $options]); ?>
    
            <?php echo GridView::widget([
                'layout' => "{items}\n<div class='p-2'>{pager}</div>",
                'options' => [
                    'class' => ['gridview', 'table-responsive'],
                ],
                'tableOptions' => [
                    'class' => ['table', 'table-striped', 'table-bordered', 'mb-0', 'table-sm'],
                    'style' => 'width: 100%; table-layout: auto;',
                ],
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'options' => ['style' => 'width: 1%; white-space: nowrap;'],
                        'contentOptions' => ['style' => 'white-space: nowrap;'],
                    ],

                    [
    'attribute' => 'title',
    'options' => ['style' => 'min-width: 25ch'],
    'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
],
                    [
    'attribute' => 'description',
    'format' => 'ntext',
    'options' => ['style' => 'min-width: 25ch'],
    'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
],
                    [
    'attribute' => 'min_amount',
    'options' => ['style' => 'min-width: 25ch'],
    'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
],
                    [
    'attribute' => 'max_amount',
    'options' => ['style' => 'min-width: 25ch'],
    'contentOptions' => ['style' => 'white-space: normal; overflow-wrap: anywhere;'],
],
                    
                    [
                        'label' => Yii::t('common', 'Record status'),
                        'value' => static fn ($model) => Yii::t('common', (bool) $model->is_deleted ? 'Deleted records' : 'Active records'),
                        'visible' => $visibility !== 'active',
                    ],
                    [
                        'class' => \common\widgets\ActionColumn::class,
                        'template' => '{view} {update} {delete} {restore}',
                        'urlCreator' => static fn ($action, $model) => \yii\helpers\Url::to(
                            $action === 'view' && (bool) $model->is_deleted
                                ? ['view', 'id' => $model->id, 'visibility' => 'deleted']
                                : [$action, 'id' => $model->id]
                        ),
                        'buttons' => [
                            'restore' => static fn ($url, $model) => Html::a(Yii::t('common', 'Restore'), $url, [
                                'class' => 'btn btn-success btn-xs',
                                'data-pjax' => '0',
                                'data-method' => 'post',
                                'data-confirm' => Yii::t('common', 'Restore this record?'),
                                'data-params' => ['verlock' => $model->verlock],
                            ]),
                            'delete' => static fn ($url, $model) => Html::a(FAS::icon('trash', ['aria' => ['hidden' => true], 'class' => ['fa-fw']]), $url, [
                                'class' => ['btn', 'btn-danger', 'btn-xs'],
                                'title' => Yii::t('yii', 'Delete'),
                                'aria-label' => Yii::t('yii', 'Delete'),
                                'data-pjax' => '0',
                                'data-confirm' => Yii::t('yii', 'Are you sure you want to delete this item?'),
                                'data-method' => 'post',
                                'data-params' => ['verlock' => $model->verlock],
                            ]),
                        ],
                        'visibleButtons' => [
                            'view' => static fn ($model) => Yii::$app->user->can('income.view', ['model' => $model])
                                && (!(bool) $model->is_deleted || Yii::$app->user->can('income.viewDeleted', ['model' => $model])),
                            'restore' => static fn ($model) => (bool) $model->is_deleted
                                && Yii::$app->user->can('income.viewDeleted', ['model' => $model])
                                && Yii::$app->user->can('income.restore', ['model' => $model]),
                            'update' => static fn ($model) => !(bool) $model->is_deleted && Yii::$app->user->can('income.update', ['model' => $model]),
                            'delete' => static fn ($model) => !(bool) $model->is_deleted && Yii::$app->user->can('income.delete', ['model' => $model]),
                        ],
                        'options' => ['style' => 'width: 1%; white-space: nowrap;'],
                        'contentOptions' => ['style' => 'white-space: nowrap;'],
                    ],
                ],
            ]); ?>
    
        </div>
        <div class="card-footer">
            <?php echo getDataProviderSummary($dataProvider) ?>
        </div>
    </div>

</div>
