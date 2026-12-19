<?php

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\ResidentMoveInSearch $model
 */

$advancedValues = $model->getAttributes(['issued_date_from', 'issued_date_to', 'arrival_date_from', 'arrival_date_to']);
$open = array_filter($advancedValues, static fn ($value): bool => $value !== null && $value !== '') !== [];
?>

<details class="p-3" <?= $open ? 'open' : '' ?>>
    <summary><?= Html::encode(Yii::t('backend', 'Advanced search')) ?></summary>

    <?php $form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'mt-3']]); ?>
    <?php foreach (['movement_scope', 'document_number', 'applicant_identity_number', 'applicant_name', 'origin_family_register_number', 'origin_head_name', 'origin_address', 'origin_rt', 'origin_rw', 'origin_village_name', 'origin_district_name', 'origin_regency_name', 'origin_province_name', 'origin_postal_code', 'origin_phone', 'destination_family_register_status', 'destination_family_id', 'destination_family_register_number', 'destination_head_identity_number', 'destination_head_name', 'destination_address', 'destination_rt', 'destination_rw', 'destination_village_id', 'notes'] as $attribute): ?>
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
            <?= $form->field($model, 'arrival_date_from')->input('date')->label(
                $model->getAttributeLabel('arrival_date') . ' ' . Yii::t('backend', 'From')
            ) ?>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <?= $form->field($model, 'arrival_date_to')->input('date')->label(
                $model->getAttributeLabel('arrival_date') . ' ' . Yii::t('backend', 'To')
            ) ?>
        </div>
    </div>
    <?= Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</details>
