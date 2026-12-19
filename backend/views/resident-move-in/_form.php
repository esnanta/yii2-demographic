<?php

use common\helpers\DemographicEventCodeHelper as Codes;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var common\models\ResidentMoveIn $model
 * @var array $options
 */
?>

<div class="resident-move-in-form">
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
            <?= $form->field($model, 'arrival_date')->input('date') ?>
            <?= $form->field($model, 'applicant_identity_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'applicant_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_family_register_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_head_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_address')->textarea(['rows' => 6]) ?>
            <?= $form->field($model, 'origin_rt')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_rw')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_village_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_district_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_regency_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_province_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_postal_code')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'origin_phone')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_family_register_status')->dropDownList(Codes::withCurrent(Codes::familyRegisterStatuses(), $model->destination_family_register_status), ['prompt' => '']) ?>
            <?= $form->field($model, 'destination_family_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['destination_family_id'], 'route' => ['/family/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('family.index')],
            ]) ?>
            <?= $form->field($model, 'destination_family_register_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_head_identity_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_head_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_address')->textarea(['rows' => 6]) ?>
            <?= $form->field($model, 'destination_rt')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_rw')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'destination_village_id')->dropDownList($options['destination_village_id'], ['prompt' => '']) ?>
            <?= $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
        </div>
        <div class="card-footer">
            <?= Html::submitButton(
                $model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'),
                ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']
            ) ?>
            <?php if (Yii::$app->user->can('residentMoveIn.index')): ?>
                <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
            <?php endif; ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
