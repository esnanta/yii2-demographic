<?php

use common\helpers\DemographicEventCodeHelper as Codes;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\ResidentMoveOutSearch $model
 */

$textAttributes = [
    'move_reason_other', 'destination_address', 'destination_rt', 'destination_rw',
    'destination_district_name', 'destination_regency_name', 'destination_province_name',
    'destination_postal_code', 'destination_phone', 'notes',
];
$advancedAttributes = array_merge([
    'issued_date_from', 'issued_date_to', 'move_date_from', 'move_date_to', 'movement_scope',
    'movement_kind', 'remaining_family_register_status', 'moving_family_register_status',
], $textAttributes);
$advancedValues = $model->getAttributes($advancedAttributes);
$open = array_filter($advancedValues, static fn ($value): bool => $value !== null && $value !== '') !== [];
?>

<details class="p-3" <?= $open ? 'open' : '' ?>>
    <summary><?= Html::encode(Yii::t('backend', 'Advanced search')) ?></summary>

    <?php $form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'mt-3']]); ?>
    <?php foreach (['document_number', 'applicant_id', 'move_reason', 'destination_village_name'] as $attribute): ?>
        <?php if (is_scalar($model->$attribute) && $model->$attribute !== ''): ?>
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
            <?= $form->field($model, 'move_date_from')->input('date')->label(
                $model->getAttributeLabel('move_date') . ' ' . Yii::t('backend', 'From')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'move_date_to')->input('date')->label(
                $model->getAttributeLabel('move_date') . ' ' . Yii::t('backend', 'To')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'movement_scope')->dropDownList(Codes::withCurrent(Codes::movementScopes(), $model->movement_scope), ['prompt' => '']) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'movement_kind')->dropDownList(Codes::withCurrent(Codes::movementKinds(), $model->movement_kind), ['prompt' => '']) ?>
        </div>
        <?php foreach (['remaining_family_register_status', 'moving_family_register_status'] as $attribute): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <?= $form->field($model, $attribute)->dropDownList(Codes::withCurrent(Codes::familyRegisterStatuses(), $model->$attribute), ['prompt' => '']) ?>
            </div>
        <?php endforeach; ?>
        <?php foreach ($textAttributes as $attribute): ?>
            <div class="col-12 col-md-6 col-xl-4"><?= $form->field($model, $attribute)->textInput() ?></div>
        <?php endforeach; ?>
    </div>
    <?= Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</details>

<?php // Preserve the applied advanced filters when the grid submits its filters. ?>
<div id="move-out-applied-filters" hidden>
    <?php foreach ($advancedValues as $attribute => $value): ?>
        <?php if ($value === null || is_scalar($value)): ?>
            <?= Html::activeHiddenInput($model, $attribute, ['id' => null]) ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
