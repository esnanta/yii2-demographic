<?php

use common\helpers\DemographicEventCodeHelper as Codes;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var common\models\Birth $model
 */
?>

<div class="birth-form">
    <?php $form = ActiveForm::begin(['options' => ['class' => 'crud-form']]); ?>
    <div class="card">
        <div class="card-body">
            <?= $form->errorSummary($model) ?>

            <?php if (!$model->isNewRecord): ?>
                <?= Html::hiddenInput('verlock', (string) $model->verlock) ?>
            <?php endif; ?>

            <?= $form->field($model, 'document_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'issued_date')->input('date') ?>
            <?= $form->field($model, 'family_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['family_id'], 'route' => ['/family/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('family.index')],
            ]) ?>
            <?= $form->field($model, 'head_of_family_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['resident_id'], 'route' => ['/resident/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
            ]) ?>
            <?= $form->field($model, 'family_member_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['family_member_id'], 'route' => ['/family-member/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('familyMember.index') || !Yii::$app->user->can('family.index') || !Yii::$app->user->can('resident.index')],
            ]) ?>
            <?= $form->field($model, 'birth_time')->textInput() ?>
            <?= $form->field($model, 'birth_type')->dropDownList(Codes::withCurrent(Codes::birthTypes(), $model->birth_type), ['prompt' => '']) ?>
            <?= $form->field($model, 'birth_weight')->input('number', ['step' => '0.01']) ?>
            <?= $form->field($model, 'birth_length')->input('number', ['step' => '0.01']) ?>
            <?= $form->field($model, 'birth_order')->input('number', ['step' => '1']) ?>
            <?= $form->field($model, 'mother_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['mother_id'], 'route' => ['/resident/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
            ]) ?>
            <?= $form->field($model, 'mother_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'mother_identity_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'mother_birth_date')->input('date') ?>
            <?= $form->field($model, 'mother_occupation')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'mother_address')->textarea(['rows' => 6]) ?>
            <?= $form->field($model, 'father_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['father_id'], 'route' => ['/resident/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
            ]) ?>
            <?= $form->field($model, 'father_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'father_identity_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'father_birth_date')->input('date') ?>
            <?= $form->field($model, 'father_occupation')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'father_address')->textarea(['rows' => 6]) ?>
            <?= $form->field($model, 'informant_id')->widget(\backend\widgets\ReferenceSelect::class, [
                'data' => $options['informant_id'], 'route' => ['/resident/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('resident.index')],
            ]) ?>
            <?= $form->field($model, 'informant_name')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'informant_identity_number')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'informant_birth_date')->input('date') ?>
            <?= $form->field($model, 'informant_occupation')->textInput(['maxlength' => true]) ?>
            <?= $form->field($model, 'informant_address')->textarea(['rows' => 6]) ?>
            <?= $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
        </div>
        <div class="card-footer">
            <?= Html::submitButton(
                $model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'),
                ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']
            ) ?>
            <?php if (Yii::$app->user->can('birth.index')): ?>
                <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
            <?php endif; ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
