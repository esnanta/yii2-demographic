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

<div class="family-member-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?php echo $form->field($model, 'family_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['family_id'], 'route' => ['/family/reference-search']]) ?>
    <?php echo $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['resident_id'], 'route' => ['/resident/reference-search']]) ?>
    <?php echo $form->field($model, 'family_relationship')->dropDownList(\common\helpers\FamilyRelationshipHelper::getList(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'start_date') ?>
    <?php echo $form->field($model, 'end_date') ?>
    <?php echo $form->field($model, 'membershipStatus')->dropDownList(\backend\models\search\FamilyMemberSearch::membershipStatuses(), ['prompt' => '']) ?>
    <?php echo $form->field($model, 'notes') ?>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::resetButton(Yii::t('backend', 'Reset'), ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
