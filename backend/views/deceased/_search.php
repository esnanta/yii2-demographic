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

    <?php echo $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['resident_id'], 'route' => ['/resident/reference-search']]) ?>
    <?php echo $form->errorSummary($model) ?>
    <?php echo $form->field($model, 'deathFrom')->label(Yii::t('common', 'Death from'))->input('date') ?>
    <?php echo $form->field($model, 'deathTo')->label(Yii::t('common', 'Death to'))->input('date') ?>
    <?php echo $form->field($model, 'burialInformation')->label(Yii::t('common', 'Burial information'))->dropDownList(\backend\models\search\DeceasedSearch::burialOptions(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'death_date')->input('date') ?>
    <?php echo $form->field($model, 'burial_date')->input('date') ?>
    <?php echo $form->field($model, 'burial_place') ?>
    <?php echo $form->field($model, 'notes') ?>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::resetButton(Yii::t('backend', 'Reset'), ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
