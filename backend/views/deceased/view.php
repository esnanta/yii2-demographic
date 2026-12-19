<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\Deceased $model
 * @var array $options
 */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Deceaseds'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="deceased-view">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('deceased.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php endif; ?>
            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('deceased.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('deceased.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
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
                <?php if (Yii::$app->user->can('deceased.viewDeleted', ['model' => $model])
                    && Yii::$app->user->can('deceased.restore', ['model' => $model])): ?>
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
                    'document_number',
                    ['attribute' => 'resident_id', 'value' => $model->resident?->resident_name],
                    ['attribute' => 'family_member_id', 'value' => $model->family_member_id === null ? null : ($options['family_member_id'][$model->family_member_id] ?? '#' . $model->family_member_id)],
                    'issued_date',
                    'death_date',
                    'death_time',
                    'death_place',
                    'death_cause',
                    'burial_date',
                    'burial_place',
                    ['attribute' => 'informant_id', 'value' => $model->informant_id === null ? null : ($options['informant_id'][$model->informant_id] ?? '#' . $model->informant_id)],
                    'informant_name',
                    'informant_identity_number',
                    'informant_relationship',
                    'informant_address:ntext',
                    'notes:ntext',
                    
                ],
            ]) ?>
        </div>
    </div>
</div>
