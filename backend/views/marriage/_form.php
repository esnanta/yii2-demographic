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
                <?php if (!$model->isNewRecord): ?>
                    <?php echo Html::activeHiddenInput($model, 'verlock'); ?>
                <?php endif; ?>

                <?php $editable = $model->editableHistoryAttributes(); ?>
                <?php if (!$model->isNewRecord): ?>
                    <p class="text-muted"><?= Html::encode(Yii::t('common', 'Recorded marriage history is protected. Use the divorce action to record a divorce.')) ?></p>
                <?php endif; ?>
                <?php foreach (['groom_id', 'bride_id', 'groom_name', 'bride_name',
                    'proposal_date', 'proposal_place', 'engagement_date', 'engagement_place',
                    'marriage_date', 'reception_date', 'reception_place', 'divorce_date', 'notes'] as $attribute): ?>
                    <?php if (!in_array($attribute, $editable, true)): ?>
                        <div class="form-group">
                            <div class="font-weight-bold"><?= Html::encode($model->getAttributeLabel($attribute)) ?></div>
                            <div><?= Html::encode(in_array($attribute, ['groom_id', 'bride_id'], true)
                                ? ($options[$attribute][$model->$attribute] ?? $model->$attribute ?? '—')
                                : ($model->$attribute ?? '—')) ?></div>
                        </div>
                    <?php elseif (in_array($attribute, ['groom_id', 'bride_id'], true)): ?>
                        <?= $form->field($model, $attribute)->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options[$attribute], 'route' => ['/resident/reference-search']]) ?>
                    <?php elseif ($attribute === 'notes'): ?>
                        <?= $form->field($model, $attribute)->textarea(['rows' => 6]) ?>
                    <?php elseif (str_ends_with($attribute, '_date')): ?>
                        <?= $form->field($model, $attribute)->input('date', in_array($attribute, ['marriage_date', 'divorce_date'], true) ? ['max' => date('Y-m-d')] : []) ?>
                    <?php else: ?>
                        <?= $form->field($model, $attribute)->textInput(['maxlength' => true]) ?>
                    <?php endif; ?>
                    <?php if ($attribute === 'bride_id' && in_array('groom_id', $editable, true)): ?>
                        <p class="text-muted"><?= Html::encode(Yii::t('common', 'Enter the names as recorded at the event. Leave the resident reference empty for an external spouse.')) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
                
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
