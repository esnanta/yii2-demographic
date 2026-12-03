<?php

use yii\helpers\Html;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;

/**
 * @var yii\web\View $this
 * @var backend\models\search\FamilyMemberSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Family Members');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-member-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('familyMember.create')): ?>            <?php echo Html::a(FAS::icon('user-plus').' '.Yii::t('backend', 'Add New {modelClass}', [
    'modelClass' => 'Family Member',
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
    'value' => static fn ($model) => ($model->family?->family_register_number ?: '#'.$model->family_id),
    'filter' => \backend\widgets\ReferenceSelect::widget(['model' => $searchModel, 'attribute' => 'family_id', 'data' => $options['family_id'], 'route' => ['/family/reference-search']]),
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'resident_id',
    'value' => static fn ($model) => $model->resident?->resident_name,
    'filter' => \backend\widgets\ReferenceSelect::widget(['model' => $searchModel, 'attribute' => 'resident_id', 'data' => $options['resident_id'], 'route' => ['/resident/reference-search']]),
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'family_relationship',
    'value' => static fn ($model) => $model->family_relationship === null ? null : \common\helpers\FamilyRelationshipHelper::getLabel((int) $model->family_relationship),
    'filter' => \common\helpers\FamilyRelationshipHelper::getList(),
    'options' => ['style' => 'width: 25%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'start_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
    'attribute' => 'end_date',
    'options' => ['style' => 'width: 12%'],
    'contentOptions' => ['style' => 'white-space: normal; word-break: break-word;'],
],
                    [
                        'attribute' => 'membershipStatus',
                        'label' => Yii::t('common', 'Membership status'),
                        'filter' => \backend\models\search\FamilyMemberSearch::membershipStatuses(),
                        'enableSorting' => false,
                        'value' => static function ($row) {
                            $today = date('Y-m-d');
                            $status = $row->end_date !== null && $row->end_date <= $today ? 'ended' : ($row->start_date !== null && $row->start_date > $today ? 'future' : 'current');
                            return \backend\models\search\FamilyMemberSearch::membershipStatuses()[$status];
                        },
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
                            'view' => static fn ($model) => Yii::$app->user->can('familyMember.view', ['model' => $model]),
                            'update' => static fn ($model) => Yii::$app->user->can('familyMember.update', ['model' => $model]),
                            'delete' => static fn ($model) => Yii::$app->user->can('familyMember.delete', ['model' => $model]),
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
