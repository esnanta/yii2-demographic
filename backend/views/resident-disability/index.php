<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\ResidentDisabilitySearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Resident Disabilities');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="resident-disability-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('residentDisability.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Resident Disability',
]), ['create'], ['class' => 'btn btn-success']); ?>
            <?php endif; ?>        </div>

        <div class="card-body p-0">
            <?php // echo $this->render('_search', ['model' => $searchModel, 'options' => $options]); ?>
    
            <?php echo GridView::widget([
                'layout' => "{items}\n{pager}",
                'options' => [
                    'class' => ['gridview', 'table-responsive'],
                ],
                'tableOptions' => [
                    'class' => ['table', 'table-striped', 'table-bordered', 'mb-0', 'table-sm'],
                    'style' => 'width: 100%; table-layout: fixed;',
                ],
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'columns' => [
                    [
                        'class' => 'yii\grid\SerialColumn',
                        'options' => ['style' => 'width: 5%'],
                        'contentOptions' => ['style' => 'white-space: nowrap;'],
                    ],

                    [
    'attribute' => 'resident_id',
    'value' => static fn ($model) => $model->resident?->resident_name,
    'filter' => \backend\widgets\ReferenceSelect::widget(['model' => $searchModel, 'attribute' => 'resident_id', 'data' => $options['resident_id'], 'route' => ['/resident/reference-search']]),
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'disability_id',
    'value' => static fn ($model) => $model->disability?->title,
    'filter' => $options['disability_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'notes',
    'format' => 'ntext',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    
                    [
                        'class' => \common\widgets\ActionColumn::class,
                        'visibleButtons' => [
                            'view' => static fn ($model) => Yii::$app->user->can('residentDisability.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('residentDisability.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('residentDisability.delete', ['model' => $model]),
                        ],
                        'options' => ['style' => 'width: 5%'],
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
