<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\FamilyMember $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="family-member-form">
    <?php $form = ActiveForm::begin(); ?>
        <div class="card">
            <div class="card-body">
                <?php echo $form->errorSummary($model); ?>

                <?php echo $form->field($model, 'family_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['family_id'], 'route' => ['/family/reference-search']]) ?>
                <?php echo $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['resident_id'], 'route' => ['/resident/reference-search']]) ?>
                <p class="text-muted"><?php echo Html::encode(Yii::t('common', 'Change the family head through the family record.')) ?></p>
                <?php echo $form->field($model, 'family_relationship')->dropDownList(\common\helpers\FamilyRelationshipHelper::getList(), ['prompt' => '']) ?>
                <?php echo $form->field($model, 'start_date')->input('date') ?>
                <?php echo $form->field($model, 'end_date')->input('date') ?>
                <?php echo $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
                
            </div>
            <div class="card-footer">
                <?php echo Html::submitButton($model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'), ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']) ?>
                <?php if (Yii::$app->user->can('familyMember.index')): ?>
                    <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
                <?php endif; ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
</div>
