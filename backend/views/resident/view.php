<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\Resident $model
 */

$this->title = $model->resident_name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Residents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="resident-view">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('resident.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php endif; ?>
            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('resident.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('resident.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => Yii::t('backend', 'Are you sure you want to delete this item?'),
                    'method' => 'post',
                    'params' => ['verlock' => $model->verlock],
                ],
            ]) ?>
            <?php endif; ?>        </div>
        <?php if ((bool) $model->is_deleted): ?>
            <div class="card-header">
                <?= Html::encode(Yii::t('common', 'Deleted records')) ?>
                <?php if (Yii::$app->user->can('resident.viewDeleted', ['model' => $model])
                    && Yii::$app->user->can('resident.restore', ['model' => $model])): ?>
                    <?= Html::a(Yii::t('common', 'Restore'), ['restore', 'id' => $model->id], [
                        'class' => 'btn btn-success',
                        'data-method' => 'post',
                        'data-confirm' => Yii::t('common', 'Restore this record?'),
                        'data-params' => ['verlock' => $model->verlock],
                    ]) ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="card-body">
            <?php echo DetailView::widget([
                'model' => $model,
                'options' => [
                    'class' => 'table table-striped table-bordered detail-view',
                    'style' => 'width: 100%; table-layout: fixed; white-space: normal; overflow-wrap: anywhere;',
                ],
                'attributes' => [
                    'identity_number',
                    'resident_name',
                    ['attribute' => 'sex_code', 'value' => $model->sex_code === null ? null : \common\helpers\SexCodeHelper::getLabel((int) $model->sex_code)],
                    'birth_place',
                    'birth_date',
                    ['attribute' => 'blood_type', 'value' => $model->blood_type === null ? null : \common\helpers\BloodTypeHelper::getLabel((int) $model->blood_type)],
                    ['attribute' => 'religion_id', 'value' => $model->religion?->title],
                    ['attribute' => 'education_id', 'value' => $model->education?->title],
                    ['attribute' => 'occupation_id', 'value' => $model->occupation?->title],
                    ['attribute' => 'income_id', 'value' => $model->income?->title],
                    ['attribute' => 'marital_status', 'value' => $model->marital_status === null ? null : \common\helpers\MaritalStatusHelper::getLabel((int) $model->marital_status)],
                    ['attribute' => 'life_status', 'value' => \common\helpers\LifeStatusHelper::getLabel((int) $model->life_status)],
                    ['attribute' => 'nationality_id', 'value' => $model->nationality?->title],
                    'passport_number',
                    'stay_permit_number',
                    'father_name',
                    'mother_name',
                    'notes:ntext',
                    
                ],
            ]) ?>
        </div>
    </div>
</div>
