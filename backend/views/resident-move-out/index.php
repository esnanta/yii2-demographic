<?php

use common\widgets\ActionColumn;
use common\helpers\DemographicEventCodeHelper as Codes;
use backend\widgets\ReferenceSelect;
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
                        'value' => static fn ($model) => Codes::label(Codes::movementScopes(), $model->movement_scope),
                        'filter' => Codes::withCurrent(Codes::movementScopes(), $searchModel->movement_scope),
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
                        'value' => static fn ($model) => Yii::$app->user->can('resident.index') ? ($model->applicant?->resident_name ?? '#' . $model->applicant_id) : '#' . $model->applicant_id,
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'applicant_id',
                            'data' => $options['applicant_id'], 'route' => ['/resident/reference-search'],
                            'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
                        ]),
                    ],
                    [
                        'attribute' => 'move_reason',
                        'value' => static fn ($model) => Codes::label(Codes::moveReasons(), $model->move_reason),
                        'filter' => Codes::withCurrent(Codes::moveReasons(), $searchModel->move_reason),
                    ],
                    'move_reason_other',
                    [
                        'attribute' => 'movement_kind',
                        'value' => static fn ($model) => Codes::label(Codes::movementKinds(), $model->movement_kind),
                        'filter' => Codes::withCurrent(Codes::movementKinds(), $searchModel->movement_kind),
                    ],
                    [
                        'attribute' => 'remaining_family_register_status',
                        'value' => static fn ($model) => Codes::label(Codes::familyRegisterStatuses(), $model->remaining_family_register_status),
                        'filter' => Codes::withCurrent(Codes::familyRegisterStatuses(), $searchModel->remaining_family_register_status),
                    ],
                    [
                        'attribute' => 'moving_family_register_status',
                        'value' => static fn ($model) => Codes::label(Codes::familyRegisterStatuses(), $model->moving_family_register_status),
                        'filter' => Codes::withCurrent(Codes::familyRegisterStatuses(), $searchModel->moving_family_register_status),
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
