<?php

use backend\widgets\ReferenceSelect;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/** @var common\models\Family $model */
/** @var yii\base\DynamicModel $formModel */
/** @var array $options */
/** @var string|null $currentHead */

$this->title = Yii::t('common', 'Change family head');
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Families'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->family_register_number ?: '#' . $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-change-head">
    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <p><?= Html::encode(Yii::t('common', 'Current family head')) ?>: <strong><?= Html::encode($currentHead ?? Yii::t('common', 'Unknown')) ?></strong></p>
            <p><?= Html::encode(Yii::t('common', 'The change takes effect today. A living former head remains a member with an unspecified relationship. A deceased former head is not assigned a new membership.')) ?></p>
            <?= $form->errorSummary($formModel) ?>
            <?= $form->field($formModel, 'head_id')->label(Yii::t('common', 'New family head'))->widget(ReferenceSelect::class, [
                'data' => $options,
                'route' => ['/resident/reference-search'],
            ])->hint(Yii::t('common', 'Clear the selection to leave the family without a head.')) ?>
        </div>
        <div class="card-footer">
            <?= Html::submitButton(Yii::t('common', 'Change family head'), ['class' => 'btn btn-warning', 'data-confirm' => Yii::t('common', 'Confirm the family head change?')]) ?>
            <?= Html::a(Yii::t('yii', 'Cancel'), ['view', 'id' => $model->id], ['class' => 'btn btn-secondary ml-2']) ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
