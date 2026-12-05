<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Resident $model
 * @var array $options
 * @var string $visibility
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="resident-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= Html::hiddenInput('visibility', $visibility) ?>
    <?php echo $form->errorSummary($model) ?>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'identity_number') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'resident_name') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'sex_code')->dropDownList(\common\helpers\SexCodeHelper::getList(), ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'birth_place') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'birth_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'blood_type')->dropDownList(\common\helpers\BloodTypeHelper::getList(), ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'religion_id')->dropDownList($options['religion_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'education_id')->dropDownList($options['education_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'occupation_id')->dropDownList($options['occupation_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'income_id')->dropDownList($options['income_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'marital_status')->dropDownList(\common\helpers\MaritalStatusHelper::getList() + ['unknown' => Yii::t('common', 'Unknown')], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'life_status')->dropDownList(\common\helpers\LifeStatusHelper::getList(), ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'nationality_id')->dropDownList($options['nationality_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'passport_number') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'stay_permit_number') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'father_name') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'mother_name') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'notes') ?></div>
    </div>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::a(Yii::t('backend', 'Reset'), ['index', 'visibility' => $visibility], ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
