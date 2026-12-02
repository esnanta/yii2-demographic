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

<div class="resident-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?php echo $form->field($model, 'identity_number') ?>
    <?php echo $form->field($model, 'resident_name') ?>
    <?php echo $form->field($model, 'sex_code')->dropDownList(\common\helpers\SexCodeHelper::getList(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'birth_place') ?>
    <?php echo $form->field($model, 'birth_date') ?>
    <?php echo $form->field($model, 'blood_type')->dropDownList(\common\helpers\BloodTypeHelper::getList(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'religion_id')->dropDownList($options['religion_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'education_id')->dropDownList($options['education_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'occupation_id')->dropDownList($options['occupation_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'income_id')->dropDownList($options['income_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'marital_status')->dropDownList(\common\helpers\MaritalStatusHelper::getList() + ['unknown' => Yii::t('common', 'Unknown')], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'life_status')->dropDownList(\common\helpers\LifeStatusHelper::getList(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'nationality_id')->dropDownList($options['nationality_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'passport_number') ?>
    <?php echo $form->field($model, 'stay_permit_number') ?>
    <?php echo $form->field($model, 'father_name') ?>
    <?php echo $form->field($model, 'mother_name') ?>
    <?php echo $form->field($model, 'notes') ?>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::resetButton(Yii::t('backend', 'Reset'), ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
