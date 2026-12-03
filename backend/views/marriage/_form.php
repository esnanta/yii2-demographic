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

<div class="marriage-form">
    <?php $form = ActiveForm::begin(); ?>
        <div class="card">
            <div class="card-body">
                <?php echo $form->errorSummary($model); ?>

                <?php echo $form->field($model, 'groom_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['groom_id'], 'route' => ['/resident/reference-search']]) ?>
                <?php echo $form->field($model, 'bride_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['bride_id'], 'route' => ['/resident/reference-search']]) ?>
                <p class="text-muted"><?php echo Html::encode(Yii::t('common', 'Enter the names as recorded at the event. Leave the resident reference empty for an external spouse.')) ?></p>
                <?php echo $form->field($model, 'groom_name')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'bride_name')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'proposal_date')->input('date') ?>
                <?php echo $form->field($model, 'proposal_place')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'engagement_date')->input('date') ?>
                <?php echo $form->field($model, 'engagement_place')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'marriage_date')->input('date', ['max' => date('Y-m-d')]) ?>
                <?php echo $form->field($model, 'reception_date')->input('date') ?>
                <?php echo $form->field($model, 'reception_place')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'divorce_date')->input('date', ['max' => date('Y-m-d')]) ?>
                <?php echo $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
                
            </div>
            <div class="card-footer">
                <?php echo Html::submitButton($model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'), ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']) ?>
                <?php if (Yii::$app->user->can('marriage.index')): ?>
                    <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
                <?php endif; ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
</div>
