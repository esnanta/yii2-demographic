<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Marriage $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="marriage-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?php echo $form->field($model, 'recordStage')->label(Yii::t('common', 'Recorded event'))->dropDownList(\backend\models\search\MarriageSearch::recordStages(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'partyType')->label(Yii::t('common', 'Party type'))->dropDownList(\backend\models\search\MarriageSearch::partyTypes(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'groom_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['groom_id'], 'route' => ['/resident/reference-search']]) ?>
    <?php echo $form->field($model, 'bride_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['bride_id'], 'route' => ['/resident/reference-search']]) ?>
    <?php echo $form->field($model, 'groom_name') ?>
    <?php echo $form->field($model, 'bride_name') ?>
    <?php echo $form->field($model, 'proposal_date') ?>
    <?php echo $form->field($model, 'proposal_place') ?>
    <?php echo $form->field($model, 'engagement_date') ?>
    <?php echo $form->field($model, 'engagement_place') ?>
    <?php echo $form->field($model, 'marriage_date') ?>
    <?php echo $form->field($model, 'reception_date') ?>
    <?php echo $form->field($model, 'reception_place') ?>
    <?php echo $form->field($model, 'divorce_date') ?>
    <?php echo $form->field($model, 'notes') ?>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::resetButton(Yii::t('backend', 'Reset'), ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
