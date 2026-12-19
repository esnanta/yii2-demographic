<?php

use common\helpers\DemographicEventCodeHelper as Codes;
use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\ResidentMoveOut $model
 */

$this->title = $model->id ?? (string) $model->getPrimaryKey();
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Resident Move Outs'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="resident-move-out-view">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center">
            <?php if (Yii::$app->user->can('residentMoveOut.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary mr-2 my-1']) ?>
            <?php endif; ?>
            <?php if (Yii::$app->user->can('residentMoveOut.update', ['model' => $model])): ?>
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
                    'move_date:date',
                    ['attribute' => 'applicant_id', 'value' => Yii::$app->user->can('resident.index') ? ($model->applicant?->resident_name ?? '#' . $model->applicant_id) : '#' . $model->applicant_id],
                    ['attribute' => 'move_reason', 'value' => Codes::label(Codes::moveReasons(), $model->move_reason)],
                    'move_reason_other',
                    ['attribute' => 'movement_kind', 'value' => Codes::label(Codes::movementKinds(), $model->movement_kind)],
                    ['attribute' => 'remaining_family_register_status', 'value' => Codes::label(Codes::familyRegisterStatuses(), $model->remaining_family_register_status)],
                    ['attribute' => 'moving_family_register_status', 'value' => Codes::label(Codes::familyRegisterStatuses(), $model->moving_family_register_status)],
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
                ],
            ]) ?>
        </div>
    </div>
</div>
