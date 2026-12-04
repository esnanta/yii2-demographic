<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\District $model
 */

$this->title = $model->title;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Districts'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="district-view">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('district.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>            <?php if (Yii::$app->user->can('district.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => Yii::t('backend', 'Are you sure you want to delete this item?'),
                    'method' => 'post',
                    'params' => ['verlock' => $model->verlock],
                ],
            ]) ?>
            <?php endif; ?>        </div>
        <div class="card-body">
            <?php echo DetailView::widget([
                'model' => $model,
                'attributes' => [
                    'title',
                    'description:ntext',
                    ['attribute' => 'regency_id', 'value' => $model->regency?->title],
                    'created_at:datetime',
                    ['attribute' => 'created_by', 'value' => $model->createdBy?->username],
                    'updated_at:datetime',
                    ['attribute' => 'updated_by', 'value' => $model->updatedBy?->username],
                    
                ],
            ]) ?>
        </div>
    </div>
</div>
