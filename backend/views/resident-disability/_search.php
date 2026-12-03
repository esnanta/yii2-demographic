<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\ResidentDisability $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="resident-disability-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?php echo $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['resident_id'], 'route' => ['/resident/reference-search']]) ?>
    <?php echo $form->field($model, 'disability_id')->dropDownList($options['disability_id'], ['prompt' => '']) ?>
    <?php echo $form->field($model, 'notes') ?>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::resetButton(Yii::t('backend', 'Reset'), ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
