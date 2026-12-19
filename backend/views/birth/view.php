<?php

use common\helpers\DemographicEventCodeHelper as Codes;
use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\Birth $model
 */

$this->title = $model->id ?? (string) $model->getPrimaryKey();
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Births'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="birth-view">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center">
            <?php if (Yii::$app->user->can('birth.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary mr-2 my-1']) ?>
            <?php endif; ?>
            <?php if (Yii::$app->user->can('birth.update', ['model' => $model])): ?>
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
                    'document_number',
                    'issued_date:date',
                    ['attribute' => 'family_id', 'value' => $model->family_id === null ? null : (Yii::$app->user->can('family.index') ? ($model->family?->family_register_number ?: '#' . $model->family_id) : '#' . $model->family_id)],
                    'head_of_family_name',
                    ['attribute' => 'resident_id', 'value' => Yii::$app->user->can('resident.index') ? ($model->resident?->resident_name ?? '#' . $model->resident_id) : '#' . $model->resident_id],
                    ['attribute' => 'family_member_id', 'value' => $model->family_member_id === null ? null : (Yii::$app->user->can('familyMember.index') && Yii::$app->user->can('resident.index') && Yii::$app->user->can('family.index') ? ($model->familyMember?->resident?->resident_name ?? '#' . $model->family_member_id) : '#' . $model->family_member_id)],
                    'birth_time:time',
                    ['attribute' => 'birth_type', 'value' => Codes::label(Codes::birthTypes(), $model->birth_type)],
                    [
                        'attribute' => 'birth_weight',
                        'format' => ['decimal', 2],
                    ],
                    [
                        'attribute' => 'birth_length',
                        'format' => ['decimal', 2],
                    ],
                    'birth_order:integer',
                    ['attribute' => 'mother_id', 'value' => $model->mother_id === null ? null : (Yii::$app->user->can('resident.index') ? ($model->mother?->resident_name ?? '#' . $model->mother_id) : '#' . $model->mother_id)],
                    'mother_name',
                    'mother_identity_number',
                    'mother_birth_date:date',
                    'mother_occupation',
                    'mother_address:ntext',
                    ['attribute' => 'father_id', 'value' => $model->father_id === null ? null : (Yii::$app->user->can('resident.index') ? ($model->father?->resident_name ?? '#' . $model->father_id) : '#' . $model->father_id)],
                    'father_name',
                    'father_identity_number',
                    'father_birth_date:date',
                    'father_occupation',
                    'father_address:ntext',
                    ['attribute' => 'informant_id', 'value' => $model->informant_id === null ? null : (Yii::$app->user->can('resident.index') ? ($model->informant?->resident_name ?? '#' . $model->informant_id) : '#' . $model->informant_id)],
                    'informant_name',
                    'informant_identity_number',
                    'informant_birth_date:date',
                    'informant_occupation',
                    'informant_address:ntext',
                    'notes:ntext',
                ],
            ]) ?>
        </div>
    </div>
</div>
