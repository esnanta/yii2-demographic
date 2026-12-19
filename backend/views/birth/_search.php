<?php

use backend\widgets\ReferenceSelect;
use common\helpers\DemographicEventCodeHelper as Codes;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\BirthSearch $model
 * @var array $options
 */

$references = [
    'family_id' => ['/family/reference-search', !Yii::$app->user->can('family.index')],
    'family_member_id' => ['/family-member/reference-search', !Yii::$app->user->can('familyMember.index') || !Yii::$app->user->can('family.index') || !Yii::$app->user->can('resident.index')],
    'mother_id' => ['/resident/reference-search', !Yii::$app->user->can('resident.index')],
    'father_id' => ['/resident/reference-search', !Yii::$app->user->can('resident.index')],
    'informant_id' => ['/resident/reference-search', !Yii::$app->user->can('resident.index')],
];
$textAttributes = [
    'head_of_family_name', 'birth_time', 'mother_identity_number', 'mother_occupation', 'mother_address',
    'father_identity_number', 'father_occupation', 'father_address', 'informant_name',
    'informant_identity_number', 'informant_occupation', 'informant_address', 'notes',
];
$advancedAttributes = array_merge([
    'issued_date_from', 'issued_date_to', 'mother_birth_date_from', 'mother_birth_date_to',
    'father_birth_date_from', 'father_birth_date_to', 'informant_birth_date_from', 'informant_birth_date_to',
    'birth_type', 'birth_weight', 'birth_length', 'birth_order',
], array_keys($references), $textAttributes);
$advancedValues = $model->getAttributes($advancedAttributes);
$open = array_filter($advancedValues, static fn ($value): bool => $value !== null && $value !== '') !== [];
?>

<details class="p-3" <?= $open ? 'open' : '' ?>>
    <summary><?= Html::encode(Yii::t('backend', 'Advanced search')) ?></summary>

    <?php $form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'mt-3']]); ?>
    <?php foreach (['document_number', 'resident_id', 'mother_name', 'father_name'] as $attribute): ?>
        <?php if (is_scalar($model->$attribute) && $model->$attribute !== ''): ?>
            <?= Html::activeHiddenInput($model, $attribute, ['id' => null]) ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach ($references as $attribute => [, $disabled]): ?>
        <?php if ($disabled && is_scalar($model->$attribute) && $model->$attribute !== ''): ?>
            <?= Html::activeHiddenInput($model, $attribute, ['id' => null]) ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'issued_date_from')->input('date')->label(
                $model->getAttributeLabel('issued_date') . ' ' . Yii::t('backend', 'From')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'issued_date_to')->input('date')->label(
                $model->getAttributeLabel('issued_date') . ' ' . Yii::t('backend', 'To')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'mother_birth_date_from')->input('date')->label(
                $model->getAttributeLabel('mother_birth_date') . ' ' . Yii::t('backend', 'From')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'mother_birth_date_to')->input('date')->label(
                $model->getAttributeLabel('mother_birth_date') . ' ' . Yii::t('backend', 'To')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'father_birth_date_from')->input('date')->label(
                $model->getAttributeLabel('father_birth_date') . ' ' . Yii::t('backend', 'From')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'father_birth_date_to')->input('date')->label(
                $model->getAttributeLabel('father_birth_date') . ' ' . Yii::t('backend', 'To')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'informant_birth_date_from')->input('date')->label(
                $model->getAttributeLabel('informant_birth_date') . ' ' . Yii::t('backend', 'From')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'informant_birth_date_to')->input('date')->label(
                $model->getAttributeLabel('informant_birth_date') . ' ' . Yii::t('backend', 'To')
            ) ?>
        </div>
        <?php foreach ($references as $attribute => [$route, $disabled]): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <?= $form->field($model, $attribute)->widget(ReferenceSelect::class, [
                    'data' => $options[$attribute], 'route' => [$route], 'options' => ['disabled' => $disabled],
                ]) ?>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'birth_type')->dropDownList(Codes::withCurrent(Codes::birthTypes(), $model->birth_type), ['prompt' => '']) ?>
        </div>
        <?php foreach (['birth_weight' => '0.01', 'birth_length' => '0.01', 'birth_order' => '1'] as $attribute => $step): ?>
            <div class="col-12 col-md-6 col-xl-4"><?= $form->field($model, $attribute)->input('number', ['step' => $step]) ?></div>
        <?php endforeach; ?>
        <?php foreach ($textAttributes as $attribute): ?>
            <div class="col-12 col-md-6 col-xl-4"><?= $form->field($model, $attribute)->textInput() ?></div>
        <?php endforeach; ?>
    </div>
    <?= Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</details>

<?php // Preserve the applied advanced filters when the grid submits its filters. ?>
<div id="birth-applied-filters" hidden>
    <?php foreach ($advancedValues as $attribute => $value): ?>
        <?php if ($value === null || is_scalar($value)): ?>
            <?= Html::activeHiddenInput($model, $attribute, ['id' => null]) ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
