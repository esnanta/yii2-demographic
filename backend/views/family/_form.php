<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Family $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="family-form">
    <?php $form = ActiveForm::begin(); ?>
        <div class="card">
            <div class="card-body">
                <?php echo $form->errorSummary($model); ?>

                <?php echo $form->field($model, 'head_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['head_id'], 'route' => ['/resident/reference-search']]) ?>
                <?php echo $form->field($model, 'family_register_number')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'address')->textarea(['rows' => 6]) ?>
                <?php echo $form->field($model, 'rt')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'rw')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'province_id')->dropDownList($options['province_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'regency_id')->dropDownList($options['regency_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'district_id')->dropDownList($options['district_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'village_id')->dropDownList($options['village_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'postal_code')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'issued_date')->input('date') ?>
                <?php echo $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
                
            </div>
            <div class="card-footer">
                <?php echo Html::submitButton($model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'), ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']) ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
</div>
