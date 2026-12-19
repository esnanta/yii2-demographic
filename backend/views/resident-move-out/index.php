<?php

use common\widgets\ActionColumn;
use rmrevin\yii\fontawesome\FAS;
use yii\grid\GridView;
use yii\grid\SerialColumn;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\ResidentMoveOutSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 */

$this->title = Yii::t('backend', 'Resident Move Outs');
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="resident-move-out-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('residentMoveOut.create')): ?>
                <?= Html::a(FAS::icon('plus') . ' ' . Yii::t('backend', 'Add New {modelClass}', ['modelClass' => Yii::t('backend', 'Resident Move Out')]), ['create'], [
                    'class' => 'btn btn-success',
                ]) ?>
            <?php endif; ?>
            <?= Html::a(Yii::t('backend', 'Reset'), ['index'], ['class' => 'btn btn-secondary']) ?>
        </div>

        <div class="card-body p-0">
            <?= $this->render('_search', ['model' => $searchModel]) ?>
            <?= Html::errorSummary($searchModel, ['class' => 'error-summary m-3']) ?>
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'layout' => "<div class=\"table-responsive\">{items}</div>\n<div class=\"p-2\">{pager}</div>",
                'options' => ['class' => 'grid-view'],
                'tableOptions' => ['class' => 'table table-striped table-bordered table-sm'],
                'columns' => [
                    ['class' => SerialColumn::class],
                    [
                        'attribute' => 'movement_scope',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'movement_scope', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'document_number',
                    [
                        'attribute' => 'issued_date',
                        'format' => 'date',
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'move_date',
                        'format' => 'date',
                        'filter' => false,
                    ],
                    [
                        'attribute' => 'applicant_id',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'applicant_id', ['class' => 'form-control', 'step' => '1']),
                    ],
                    [
                        'attribute' => 'move_reason',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'move_reason', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'move_reason_other',
                    [
                        'attribute' => 'movement_kind',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'movement_kind', ['class' => 'form-control', 'step' => '1']),
                    ],
                    [
                        'attribute' => 'remaining_family_register_status',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'remaining_family_register_status', ['class' => 'form-control', 'step' => '1']),
                    ],
                    [
                        'attribute' => 'moving_family_register_status',
                        'format' => 'integer',
                        'filter' => Html::activeInput('number', $searchModel, 'moving_family_register_status', ['class' => 'form-control', 'step' => '1']),
                    ],
                    'destination_address:ntext',
                    'destination_rt',
                    'destination_rw',
                    'destination_village_name',
                    'destination_district_name',
                    'destination_regency_name',
                    'destination_province_name',
                    'destination_postal_code',
                    'destination_phone',
                    'notes:ntext',
                    [
                        'class' => ActionColumn::class,
                        'template' => '{view} {update}',
                        'contentOptions' => ['class' => 'text-nowrap'],
                        'visibleButtons' => [
                            'view' => static fn ($model): bool => Yii::$app->user->can('residentMoveOut.view', ['model' => $model]),
                            'update' => static fn ($model): bool => Yii::$app->user->can('residentMoveOut.update', ['model' => $model]),
                        ],
                    ],
                ],
            ]) ?>
        </div>
        <div class="card-footer">
            <?= getDataProviderSummary($dataProvider) ?>
        </div>
    </div>
</div>
