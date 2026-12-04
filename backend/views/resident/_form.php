<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Resident $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="resident-form">
    <?php $form = ActiveForm::begin(); ?>
        <div class="card">
            <div class="card-body">
                <?php echo $form->errorSummary($model); ?>
                <?php if (!$model->isNewRecord): ?>
                    <?php echo Html::activeHiddenInput($model, 'verlock'); ?>
                <?php endif; ?>

                <?php echo $form->field($model, 'identity_number')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'resident_name')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'sex_code')->dropDownList(\common\helpers\SexCodeHelper::getList(), ['prompt' => '']) ?>
                <?php echo $form->field($model, 'birth_place')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'birth_date')->input('date') ?>
                <?php echo $form->field($model, 'blood_type')->dropDownList(\common\helpers\BloodTypeHelper::getList(), ['prompt' => '']) ?>
                <?php echo $form->field($model, 'religion_id')->dropDownList($options['religion_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'education_id')->dropDownList($options['education_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'occupation_id')->dropDownList($options['occupation_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'income_id')->dropDownList($options['income_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'nationality_id')->dropDownList($options['nationality_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'passport_number')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'stay_permit_number')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'father_name')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'mother_name')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
                
            </div>
            <div class="card-footer">
                <?php echo Html::submitButton($model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'), ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']) ?>
                <?php if (Yii::$app->user->can('resident.index')): ?>
                    <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
                <?php endif; ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
</div>
