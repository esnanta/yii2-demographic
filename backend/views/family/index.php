<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\FamilySearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Families');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('family.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Family',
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
    'attribute' => 'head_id',
    'value' => static fn ($model) => $model->head?->resident_name,
    'filter' => \backend\widgets\ReferenceSelect::widget(['model' => $searchModel, 'attribute' => 'head_id', 'data' => $options['head_id'], 'route' => ['/resident/reference-search']]),
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'family_register_number',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'address',
    'format' => 'ntext',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'rt',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'rw',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'province_id',
    'value' => static fn ($model) => $model->province?->title,
    'filter' => $options['province_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'regency_id',
    'value' => static fn ($model) => $model->regency?->title,
    'filter' => $options['regency_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'district_id',
    'value' => static fn ($model) => $model->district?->title,
    'filter' => $options['district_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'village_id',
    'value' => static fn ($model) => $model->village?->title,
    'filter' => $options['village_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'postal_code',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'issued_date',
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
                            'view' => static fn ($model) => Yii::$app->user->can('family.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('family.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('family.delete', ['model' => $model]),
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
