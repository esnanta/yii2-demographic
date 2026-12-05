<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Family $model
 * @var array $options
 * @var string $visibility
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="family-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= Html::hiddenInput('visibility', $visibility) ?>
    <?php echo $form->errorSummary($model) ?>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'head_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['head_id'], 'route' => ['/resident/reference-search']]) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'family_register_number') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'address') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'rt') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'rw') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'province_id')->dropDownList($options['province_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'regency_id')->dropDownList($options['regency_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'district_id')->dropDownList($options['district_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'village_id')->dropDownList($options['village_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'postal_code') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'issued_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'notes') ?></div>
    </div>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::a(Yii::t('backend', 'Reset'), ['index', 'visibility' => $visibility], ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
