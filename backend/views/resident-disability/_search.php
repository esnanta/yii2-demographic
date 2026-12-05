<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\ResidentDisability $model
 * @var array $options
 * @var string $visibility
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="resident-disability-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= Html::hiddenInput('visibility', $visibility) ?>
    <?php echo $form->errorSummary($model) ?>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['resident_id'], 'route' => ['/resident/reference-search']]) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'disability_id')->dropDownList($options['disability_id'], ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'notes') ?></div>
    </div>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::a(Yii::t('backend', 'Reset'), ['index', 'visibility' => $visibility], ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
