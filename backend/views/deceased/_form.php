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

<div class="deceased-form">
    <?php $form = ActiveForm::begin(); ?>
        <div class="card">
            <div class="card-body">
                <?php echo $form->errorSummary($model); ?>
                <?php if (!$model->isNewRecord): ?>
                    <?php echo Html::activeHiddenInput($model, 'verlock'); ?>
                <?php endif; ?>

                <?php if ($model->isNewRecord): ?>
                    <?php echo $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['resident_id'], 'route' => ['/resident/reference-search']]) ?>
                    <p class="text-muted"><?php echo Html::encode(Yii::t('common', 'A previously deleted death record will be restored with its original details.')) ?></p>
                <?php else: ?>
                    <?= \yii\widgets\DetailView::widget([
                        'model' => $model,
                        'attributes' => [
                            ['attribute' => 'resident_id', 'value' => $options['resident_id'][$model->getOldAttribute('resident_id')] ?? '#' . $model->getOldAttribute('resident_id')],
                        ],
                    ]) ?>
                    <p class="text-muted"><?= Html::encode(Yii::t('common', 'The resident of a recorded death cannot be changed.')) ?></p>
                <?php endif; ?>
                <?php echo $form->field($model, 'death_date')->input('date', ['max' => date('Y-m-d')]) ?>
                <?php echo $form->field($model, 'burial_date')->input('date') ?>
                <?php echo $form->field($model, 'burial_place')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
                
            </div>
            <div class="card-footer">
                <?php echo Html::submitButton($model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'), ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']) ?>
                <?php if (Yii::$app->user->can('deceased.index')): ?>
                    <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
                <?php endif; ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
</div>
