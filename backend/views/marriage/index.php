<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\MarriageSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Marriages');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="marriage-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('marriage.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Marriage',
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
                        'attribute' => 'recordStage',
                        'label' => Yii::t('common', 'Recorded event'),
                        'filter' => \backend\models\search\MarriageSearch::recordStages(),
                        'enableSorting' => false,
                        'value' => static function ($model) {
                            $events = [];
                            foreach (['proposal_date' => 'proposal', 'engagement_date' => 'engagement', 'marriage_date' => 'confirmed', 'divorce_date' => 'divorced'] as $attribute => $stage) {
                                if ($model->$attribute !== null && (!in_array($stage, ['confirmed', 'divorced'], true) || $model->$attribute <= date('Y-m-d'))) {
                                    $events[] = \backend\models\search\MarriageSearch::recordStages()[$stage];
                                }
                            }
                            return implode(', ', $events);
                        },
                    ],
                    [
                        'attribute' => 'partyType',
                        'label' => Yii::t('common', 'Party type'),
                        'filter' => \backend\models\search\MarriageSearch::partyTypes(),
                        'enableSorting' => false,
                        'value' => static fn ($model) => \backend\models\search\MarriageSearch::partyTypes()[$model->groom_id === null || $model->bride_id === null ? 'external' : 'registered'],
                    ],
                    [
    'attribute' => 'groom_id',
    'value' => static fn ($model) => $model->groom?->resident_name,
    'filter' => \backend\widgets\ReferenceSelect::widget(['model' => $searchModel, 'attribute' => 'groom_id', 'data' => $options['groom_id'], 'route' => ['/resident/reference-search']]),
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'bride_id',
    'value' => static fn ($model) => $model->bride?->resident_name,
    'filter' => \backend\widgets\ReferenceSelect::widget(['model' => $searchModel, 'attribute' => 'bride_id', 'data' => $options['bride_id'], 'route' => ['/resident/reference-search']]),
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'groom_name',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'bride_name',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'proposal_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'proposal_place',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'engagement_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'engagement_place',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'marriage_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'reception_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'reception_place',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'divorce_date',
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
                            'view' => static fn ($model) => Yii::$app->user->can('marriage.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('marriage.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('marriage.delete', ['model' => $model]),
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
