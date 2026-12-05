<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Marriage $model
 * @var array $options
 * @var string $visibility
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="marriage-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= Html::hiddenInput('visibility', $visibility) ?>
    <?php echo $form->errorSummary($model) ?>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'recordStage')->label(Yii::t('common', 'Recorded event'))->dropDownList(\backend\models\search\MarriageSearch::recordStages(), ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'partyType')->label(Yii::t('common', 'Party type'))->dropDownList(\backend\models\search\MarriageSearch::partyTypes(), ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'groom_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['groom_id'], 'route' => ['/resident/reference-search']]) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'bride_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['bride_id'], 'route' => ['/resident/reference-search']]) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'groom_name') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'bride_name') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'proposal_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'proposal_place') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'engagement_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'engagement_place') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'marriage_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'reception_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'reception_place') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'divorce_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'notes') ?></div>
    </div>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::a(Yii::t('backend', 'Reset'), ['index', 'visibility' => $visibility], ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
