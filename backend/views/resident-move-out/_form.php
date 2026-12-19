<?php

use common\helpers\DemographicEventCodeHelper as Codes;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var common\models\ResidentMoveOut $model
 */
?>

<div class="resident-move-out-form">
    <?php $form = ActiveForm::begin(['options' => ['class' => 'crud-form']]); ?>
    <div class="card">
        <div class="card-body">
            <?= $form->errorSummary($model) ?>

            <?php if (!$model->isNewRecord): ?>
                <?= Html::hiddenInput('verlock', (string) $model->verlock) ?>
            <?php endif; ?>

            <?= $form->field($model, 'movement_scope')->dropDownList(Codes::withCurrent(Codes::movementScopes(), $model->movement_scope), ['prompt' => '']) ?>
            <?= $form->field($model, 'document_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'issued_date')->input('date') ?>
            <?= $form->field($model, 'move_date')->input('date') ?>
            <?= $form->field($model, 'applicant_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['applicant_id'], 'route' => ['/resident/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
            ]) ?>
            <?= $form->field($model, 'move_reason')->dropDownList(Codes::withCurrent(Codes::moveReasons(), $model->move_reason), ['prompt' => '']) ?>
            <?= $form->field($model, 'move_reason_other')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'movement_kind')->dropDownList(Codes::withCurrent(Codes::movementKinds(), $model->movement_kind), ['prompt' => '']) ?>
            <?= $form->field($model, 'remaining_family_register_status')->dropDownList(Codes::withCurrent(Codes::familyRegisterStatuses(), $model->remaining_family_register_status), ['prompt' => '']) ?>
            <?= $form->field($model, 'moving_family_register_status')->dropDownList(Codes::withCurrent(Codes::familyRegisterStatuses(), $model->moving_family_register_status), ['prompt' => '']) ?>
            <?= $form->field($model, 'destination_address')->textarea(['rows' => 6]) ?>
            <?= $form->field($model, 'destination_rt')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_rw')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_village_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_district_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_regency_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_province_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_postal_code')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_phone')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
        </div>
        <div class="card-footer">
            <?= Html::submitButton(
                $model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'),
                ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']
            ) ?>
            <?php if (Yii::$app->user->can('residentMoveOut.index')): ?>
                <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
            <?php endif; ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
