<?php

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var common\models\FamilyCard $model
 */

$this->title = $model->family_card_number;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Family Cards'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-card-view">
    <div class="card">
        <div class="card-header">
            <?php if (Yii::$app->user->can('familyCard.update', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Update'), ['update', 'id' => $model->id], ['class' => 'btn btn-primary']) ?>
            <?php endif; ?>            <?php if (Yii::$app->user->can('familyCard.delete', ['model' => $model])): ?>            <?php echo Html::a(Yii::t('backend', 'Delete'), ['delete', 'id' => $model->id], [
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
                    ['attribute' => 'family_id', 'value' => $model->family?->family_card_number],
                    'family_card_number',
                    'issued_date',
                    'document_path',
                    'notes:ntext',
                    
                ],
            ]) ?>
        </div>
    </div>
</div>
