<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\ResidentSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Residents');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="resident-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('resident.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Resident',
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
    'attribute' => 'identity_number',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'resident_name',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'sex_code',
    'value' => static fn ($model) => $model->sex_code === null ? null : \common\helpers\SexCodeHelper::getLabel((int) $model->sex_code),
    'filter' => \common\helpers\SexCodeHelper::getList(),
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'birth_place',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'birth_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'blood_type',
    'value' => static fn ($model) => $model->blood_type === null ? null : \common\helpers\BloodTypeHelper::getLabel((int) $model->blood_type),
    'filter' => \common\helpers\BloodTypeHelper::getList(),
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'religion_id',
    'value' => static fn ($model) => $model->religion?->title,
    'filter' => $options['religion_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'education_id',
    'value' => static fn ($model) => $model->education?->title,
    'filter' => $options['education_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'occupation_id',
    'value' => static fn ($model) => $model->occupation?->title,
    'filter' => $options['occupation_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'income_id',
    'value' => static fn ($model) => $model->income?->title,
    'filter' => $options['income_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'marital_status',
    'value' => static fn ($model) => $model->marital_status === null ? null : \common\helpers\MaritalStatusHelper::getLabel((int) $model->marital_status),
    'filter' => \common\helpers\MaritalStatusHelper::getList() + ['unknown' => Yii::t('common', 'Unknown')],
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'life_status',
    'value' => static fn ($model) => \common\helpers\LifeStatusHelper::getLabel((int) $model->life_status),
    'filter' => \common\helpers\LifeStatusHelper::getList(),
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'nationality_id',
    'value' => static fn ($model) => $model->nationality?->title,
    'filter' => $options['nationality_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'passport_number',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'stay_permit_number',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'father_name',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'mother_name',
    'options' => ['style' => 'width: 25%'],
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
                            'view' => static fn ($model) => Yii::$app->user->can('resident.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('resident.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('resident.delete', ['model' => $model]),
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
