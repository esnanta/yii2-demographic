<?php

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
                    'movement_scope:integer',
                    'document_number',
                    'issued_date:date',
                    'move_date:date',
                    'applicant_id:integer',
                    'move_reason:integer',
                    'move_reason_other',
                    'movement_kind:integer',
                    'remaining_family_register_status:integer',
                    'moving_family_register_status:integer',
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
