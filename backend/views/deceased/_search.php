<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Deceased $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="deceased-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?php echo $form->field($model, 'resident_id')->dropDownList($options['resident_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'death_date') ?>
    <?php echo $form->field($model, 'burial_date') ?>
    <?php echo $form->field($model, 'burial_place') ?>
    <?php echo $form->field($model, 'notes') ?>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::resetButton(Yii::t('backend', 'Reset'), ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
