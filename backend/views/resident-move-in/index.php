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
 * @var backend\models\search\ResidentMoveInSearch $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array $options
 */

$this->title = Yii::t('backend', 'Resident Move Ins');
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="resident-move-in-index">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('residentMoveIn.create')): ?>
                <?= Html::a(FAS::icon('plus') . ' ' . Yii::t('backend', 'Add New {modelClass}', ['modelClass' => Yii::t('backend', 'Resident Move In')]), ['create'], [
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
                        'attribute' => 'arrival_date',
                        'format' => 'date',
                        'filter' => false,
                    ],
                    'applicant_identity_number',
                    'applicant_name',
                    'origin_family_register_number',
                    'origin_head_name',
                    'origin_address:ntext',
                    'origin_rt',
                    'origin_rw',
                    'origin_village_name',
                    'origin_district_name',
                    'origin_regency_name',
                    'origin_province_name',
                    'origin_postal_code',
                    'origin_phone',
                    [
                        'attribute' => 'destination_family_register_status',
                        'value' => static fn ($model) => Codes::label(Codes::familyRegisterStatuses(), $model->destination_family_register_status),
                        'filter' => Codes::withCurrent(Codes::familyRegisterStatuses(), $searchModel->destination_family_register_status),
                    ],
                    [
                        'attribute' => 'destination_family_id',
                        'value' => static fn ($model) => $model->destination_family_id === null ? null
                            : (Yii::$app->user->can('family.index') ? ($model->destinationFamily?->family_register_number ?: '#' . $model->destination_family_id) : '#' . $model->destination_family_id),
                        'filter' => ReferenceSelect::widget([
                            'model' => $searchModel, 'attribute' => 'destination_family_id',
                            'data' => $options['destination_family_id'], 'route' => ['/family/reference-search'],
                            'options' => ['disabled' => !Yii::$app->user->can('family.index')],
                        ]),
                    ],
                    'destination_family_register_number',
                    'destination_head_identity_number',
                    'destination_head_name',
                    'destination_address:ntext',
                    'destination_rt',
                    'destination_rw',
                    [
                        'attribute' => 'destination_village_id',
                        'value' => static fn (\common\models\ResidentMoveIn $model) => $model->destinationVillage?->title,
                        'filter' => $options['destination_village_id'],
                    ],
                    'notes:ntext',
                    [
                        'class' => ActionColumn::class,
                        'template' => '{view} {update}',
                        'contentOptions' => ['class' => 'text-nowrap'],
                        'visibleButtons' => [
                            'view' => static fn ($model): bool => Yii::$app->user->can('residentMoveIn.view', ['model' => $model]),
                            'update' => static fn ($model): bool => Yii::$app->user->can('residentMoveIn.update', ['model' => $model]),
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
