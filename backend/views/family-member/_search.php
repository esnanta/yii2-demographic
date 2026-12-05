<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\FamilyMember $model
 * @var array $options
 * @var string $visibility
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="family-member-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= Html::hiddenInput('visibility', $visibility) ?>
    <?php echo $form->errorSummary($model) ?>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'family_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['family_id'], 'route' => ['/family/reference-search']]) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'resident_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['resident_id'], 'route' => ['/resident/reference-search']]) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'family_relationship')->dropDownList(\common\helpers\FamilyRelationshipHelper::getList(), ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'start_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'end_date')->input('date') ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'membershipStatus')->label(Yii::t('common', 'Membership status'))->dropDownList(\backend\models\search\FamilyMemberSearch::membershipStatuses(), ['prompt' => '']) ?></div>
        <div class="col-12 col-md-6 col-xl-4"><?php echo $form->field($model, 'notes') ?></div>
    </div>

    <div class="form-group">
        <?php echo Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
        <?php echo Html::a(Yii::t('backend', 'Reset'), ['index', 'visibility' => $visibility], ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
