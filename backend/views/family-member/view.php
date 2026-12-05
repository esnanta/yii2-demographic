<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\FamilyMember $model
 */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Family Members'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-member-view">
    <div class="card">
        <div class="card-header">
            <?php if (!(bool) $model->is_deleted && $model->canTransfer()
                && Yii::$app->user->can('familyMember.update', ['model' => $model])
                && Yii::$app->user->can('familyMember.create')
                && Yii::$app->user->can('family.index')): ?>
                <?= Html::a(Yii::t('common', 'Transfer membership'), ['transfer', 'id' => $model->id], ['class' => 'btn btn-warning']) ?>
            <?php endif; ?>
            <?php if (Yii::$app->user->can('familyMember.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php endif; ?>
            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('familyMember.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('familyMember.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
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
                <?php if (Yii::$app->user->can('familyMember.viewDeleted', ['model' => $model])
                    && Yii::$app->user->can('familyMember.restore', ['model' => $model])): ?>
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
                    ['attribute' => 'family_id', 'value' => ($model->family?->family_register_number ?: '#'.$model->family_id)],
                    ['attribute' => 'resident_id', 'value' => $model->resident?->resident_name],
                    ['attribute' => 'family_relationship', 'value' => $model->family_relationship === null ? null : \common\helpers\FamilyRelationshipHelper::getLabel((int) $model->family_relationship)],
                    'start_date',
                    'end_date',
                    'notes:ntext',
                    
                ],
            ]) ?>
        </div>
    </div>
</div>
