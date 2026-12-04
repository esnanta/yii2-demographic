<?php

use backend\models\FamilyMemberTransferForm;
use backend\widgets\ReferenceSelect;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/** @var common\models\FamilyMember $model */
/** @var FamilyMemberTransferForm $formModel */
/** @var array $options */
/** @var string $sourceLabel */
/** @var string|null $residentLabel */

$this->title = Yii::t('common', 'Transfer membership');
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Family Members'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => (string) $model->id, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = $this->title;
?>

<div class="family-member-transfer">
    <?php $form = ActiveForm::begin(); ?>
    <div class="card">
        <div class="card-body">
            <dl>
                <dt><?= Html::encode(Yii::t('common', 'Resident ID')) ?></dt>
                <dd><?= Html::encode($residentLabel ?? '#' . $model->resident_id) ?></dd>
                <dt><?= Html::encode(Yii::t('common', 'Source family')) ?></dt>
                <dd><?= Html::encode($sourceLabel) ?></dd>
            </dl>
            <p><?= Html::encode(Yii::t('common', 'The existing membership will end on the transfer date and a new membership will begin on that date.')) ?></p>
            <?= $form->errorSummary($formModel) ?>
            <?= Html::hiddenInput($formModel->formName() . '[verlock]', $model->verlock) ?>
            <?= $form->field($formModel, 'family_id')->widget(ReferenceSelect::class, [
                'data' => $options,
                'route' => ['/family/reference-search'],
            ]) ?>
            <?= $form->field($formModel, 'transfer_date')->input('date', ['max' => date('Y-m-d')]) ?>
            <?= $form->field($formModel, 'family_relationship')->dropDownList(FamilyMemberTransferForm::relationshipOptions(), ['prompt' => '']) ?>
        </div>
        <div class="card-footer">
            <?= Html::submitButton(Yii::t('common', 'Transfer membership'), ['class' => 'btn btn-warning']) ?>
            <?= Html::a(Yii::t('yii', 'Cancel'), ['view', 'id' => $model->id], ['class' => 'btn btn-secondary ml-2']) ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
