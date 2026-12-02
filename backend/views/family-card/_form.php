<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\FamilyCard $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="family-card-form">
    <?php $form = ActiveForm::begin(); ?>
        <div class="card">
            <div class="card-body">
                <?php echo $form->errorSummary($model); ?>

                <?php echo $form->field($model, 'family_id')->dropDownList($options['family_id'], ['prompt' => '']) ?>
                <?php echo $form->field($model, 'family_card_number')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'issued_date')->input('date') ?>
                <?php echo $form->field($model, 'document_path')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
                
            </div>
            <div class="card-footer">
                <?php echo Html::submitButton($model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'), ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']) ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
</div>
