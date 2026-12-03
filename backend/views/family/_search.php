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

<div class="family-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?php echo $form->field($model, 'head_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['head_id'], 'route' => ['/resident/reference-search']]) ?>
    <?php echo $form->field($model, 'family_register_number') ?>
    <?php echo $form->field($model, 'address') ?>
    <?php echo $form->field($model, 'rt') ?>
    <?php echo $form->field($model, 'rw') ?>
    <?php echo $form->field($model, 'province_id')->dropDownList($options['province_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'regency_id')->dropDownList($options['regency_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'district_id')->dropDownList($options['district_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'village_id')->dropDownList($options['village_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'postal_code') ?>
    <?php echo $form->field($model, 'issued_date') ?>
    <?php echo $form->field($model, 'notes') ?>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::resetButton(Yii::t('backend', 'Reset'), ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
