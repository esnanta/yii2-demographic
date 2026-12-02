<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\FamilyCardSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Family Cards');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-card-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('familyCard.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Family Card',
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
    'attribute' => 'family_id',
    'value' => static fn ($model) => $model->family?->family_card_number,
    'filter' => $options['family_id'],
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'family_card_number',
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'issued_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'document_path',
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
                            'view' => static fn ($model) => Yii::$app->user->can('familyCard.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('familyCard.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('familyCard.delete', ['model' => $model]),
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
