<?php

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\Marriage $model */
/** @var backend\models\MarriageDivorceForm $formModel */

$this->title = Yii::t('common', 'Record divorce');
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Marriages'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => (string) $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="marriage-divorce">
    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <dl>
                <dt><?= Html::encode($model->getAttributeLabel('groom_name')) ?></dt>
                <dd><?= Html::encode($model->groom_name) ?></dd>
                <dt><?= Html::encode($model->getAttributeLabel('bride_name')) ?></dt>
                <dd><?= Html::encode($model->bride_name) ?></dd>
                <dt><?= Html::encode($model->getAttributeLabel('marriage_date')) ?></dt>
                <dd><?= Html::encode($model->marriage_date) ?></dd>
            </dl>
            <p><?= Html::encode(Yii::t('common', 'Recording a divorce preserves the marriage history and updates resident marital status.')) ?></p>
            <?= $form->errorSummary($formModel) ?>
            <?= Html::hiddenInput($formModel->formName() . '[verlock]', $model->verlock) ?>
            <?= $form->field($formModel, 'divorce_date')->input('date', ['min' => $model->marriage_date, 'max' => date('Y-m-d')]) ?>
        </div>
        <div class="card-footer">
            <?= Html::submitButton(Yii::t('common', 'Record divorce'), ['class' => 'btn btn-warning', 'data-confirm' => Yii::t('common', 'Confirm recording this divorce?')]) ?>
            <?= Html::a(Yii::t('yii', 'Cancel'), ['view', 'id' => $model->id], ['class' => 'btn btn-secondary ml-2']) ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
