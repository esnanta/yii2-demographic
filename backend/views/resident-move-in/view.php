<?php

use common\helpers\DemographicEventCodeHelper as Codes;
use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\ResidentMoveIn $model
 */

$this->title = $model->id ?? (string) $model->getPrimaryKey();
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Resident Move Ins'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="resident-move-in-view">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center">
            <?php if (Yii::$app->user->can('residentMoveIn.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary mr-2 my-1']) ?>
            <?php endif; ?>
            <?php if (Yii::$app->user->can('residentMoveIn.update', ['model' => $model])): ?>
                <?= Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], [
                    'class' => 'btn btn-primary mr-2 my-1',
                ]) ?>
            <?php endif; ?>
        </div>
        <div class="card-body table-responsive">
            <?= DetailView::widget([
                'model' => $model,
                'options' => ['class' => 'table table-striped table-bordered detail-view'],
                'attributes' => [
                    ['attribute' => 'movement_scope', 'value' => Codes::label(Codes::movementScopes(), $model->movement_scope)],
                    'document_number',
                    'issued_date:date',
                    'arrival_date:date',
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
                    ['attribute' => 'destination_family_register_status', 'value' => Codes::label(Codes::familyRegisterStatuses(), $model->destination_family_register_status)],
                    ['attribute' => 'destination_family_id', 'value' => $model->destination_family_id === null ? null
                        : (Yii::$app->user->can('family.index') ? ($model->destinationFamily?->family_register_number ?: '#' . $model->destination_family_id) : '#' . $model->destination_family_id)],
                    'destination_family_register_number',
                    'destination_head_identity_number',
                    'destination_head_name',
                    'destination_address:ntext',
                    'destination_rt',
                    'destination_rw',
                    [
                        'attribute' => 'destination_village_id',
                        'value' => $model->destinationVillage?->title,
                    ],
                    'notes:ntext',
                ],
            ]) ?>
        </div>
    </div>
</div>
