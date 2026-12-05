<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\Marriage $model
 */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Marriages'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="marriage-view">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('marriage.index')): ?>
                <?= Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php endif; ?>
            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('marriage.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>
            <?php if (!(bool) $model->is_deleted && $model->canDivorce()
                && Yii::$app->user->can('marriage.update', ['model' => $model])
                && Yii::$app->user->can('marriage.view', ['model' => $model])): ?>
                <?= Html::a(Yii::t('common', 'Record divorce'), ['divorce', 'id' => $model->id], ['class' => 'btn btn-warning']) ?>
            <?php endif; ?>
            <?php if (!(bool) $model->is_deleted && Yii::$app->user->can('marriage.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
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
                <?php if (Yii::$app->user->can('marriage.viewDeleted', ['model' => $model])
                    && Yii::$app->user->can('marriage.restore', ['model' => $model])): ?>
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
                    ['attribute' => 'groom_id', 'value' => $model->groom?->resident_name],
                    ['attribute' => 'bride_id', 'value' => $model->bride?->resident_name],
                    'groom_name',
                    'bride_name',
                    'proposal_date',
                    'proposal_place',
                    'engagement_date',
                    'engagement_place',
                    'marriage_date',
                    'reception_date',
                    'reception_place',
                    'divorce_date',
                    'notes:ntext',
                    
                ],
            ]) ?>
        </div>
    </div>
</div>
