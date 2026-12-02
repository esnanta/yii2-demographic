<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\Family $model
 */

$this->title = $model->id;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Families'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-view">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('family.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>            <?php if (Yii::$app->user->can('family.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => Yii::t('backend', 'Are you sure you want to delete this item?'),
                    'method' => 'post',
                ],
            ]) ?>
            <?php endif; ?>        </div>
        <div class="card-body">
            <?php echo DetailView::widget([
                'model' => $model,
                'attributes' => [
                    'head_id',
                    'family_register_number',
                    'address:ntext',
                    'rt',
                    'rw',
                    ['attribute' => 'province_id', 'value' => $model->province?->title],
                    ['attribute' => 'regency_id', 'value' => $model->regency?->title],
                    ['attribute' => 'district_id', 'value' => $model->district?->title],
                    ['attribute' => 'village_id', 'value' => $model->village?->title],
                    'postal_code',
                    'issued_date',
                    'notes:ntext',
                    
                ],
            ]) ?>
        </div>
    </div>
</div>
