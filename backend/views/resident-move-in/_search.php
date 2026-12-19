<?php

use backend\widgets\ReferenceSelect;
use common\helpers\DemographicEventCodeHelper as Codes;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\ResidentMoveInSearch $model
 * @var array $options
 */

$textAttributes = [
    'applicant_identity_number', 'origin_family_register_number', 'origin_head_name', 'origin_address',
    'origin_rt', 'origin_rw', 'origin_district_name', 'origin_regency_name', 'origin_province_name',
    'origin_postal_code', 'origin_phone', 'destination_family_register_number',
    'destination_head_identity_number', 'destination_head_name', 'destination_address', 'destination_rt',
    'destination_rw', 'notes',
];
$advancedAttributes = array_merge([
    'issued_date_from', 'issued_date_to', 'arrival_date_from', 'arrival_date_to',
    'movement_scope', 'destination_family_register_status', 'destination_family_id',
], $textAttributes);
$advancedValues = $model->getAttributes($advancedAttributes);
$open = array_filter($advancedValues, static fn ($value): bool => $value !== null && $value !== '') !== [];
?>

<details class="p-3" <?= $open ? 'open' : '' ?>>
    <summary><?= Html::encode(Yii::t('backend', 'Advanced search')) ?></summary>

    <?php $form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'mt-3']]); ?>
    <?php foreach (['document_number', 'applicant_name', 'origin_village_name', 'destination_village_id'] as $attribute): ?>
        <?php if (is_scalar($model->$attribute) && $model->$attribute !== ''): ?>
            <?= Html::activeHiddenInput($model, $attribute, ['id' => null]) ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!Yii::$app->user->can('family.index') && is_scalar($model->destination_family_id) && $model->destination_family_id !== ''): ?>
        <?= Html::activeHiddenInput($model, 'destination_family_id', ['id' => null]) ?>
    <?php endif; ?>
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
            <?= $form->field($model, 'arrival_date_from')->input('date')->label(
                $model->getAttributeLabel('arrival_date') . ' ' . Yii::t('backend', 'From')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'arrival_date_to')->input('date')->label(
                $model->getAttributeLabel('arrival_date') . ' ' . Yii::t('backend', 'To')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'movement_scope')->dropDownList(Codes::withCurrent(Codes::movementScopes(), $model->movement_scope), ['prompt' => '']) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'destination_family_register_status')->dropDownList(Codes::withCurrent(Codes::familyRegisterStatuses(), $model->destination_family_register_status), ['prompt' => '']) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'destination_family_id')->widget(ReferenceSelect::class, [
                'data' => $options['destination_family_id'], 'route' => ['/family/reference-search'],
                'options' => ['disabled' => !Yii::$app->user->can('family.index')],
            ]) ?>
        </div>
        <?php foreach ($textAttributes as $attribute): ?>
            <div class="col-12 col-md-6 col-xl-4"><?= $form->field($model, $attribute)->textInput() ?></div>
        <?php endforeach; ?>
    </div>
    <?= Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</details>

<?php // Preserve the applied advanced filters when the grid submits its filters. ?>
<div id="move-in-applied-filters" hidden>
    <?php foreach ($advancedValues as $attribute => $value): ?>
        <?php if ($value === null || is_scalar($value)): ?>
            <?= Html::activeHiddenInput($model, $attribute, ['id' => null]) ?>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
