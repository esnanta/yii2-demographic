<?php

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\ResidentMoveOutSearch $model
 */

$advancedValues = $model->getAttributes(['issued_date_from', 'issued_date_to', 'move_date_from', 'move_date_to']);
$open = array_filter($advancedValues, static fn ($value): bool => $value !== null && $value !== '') !== [];
?>

<details class="p-3" <?= $open ? 'open' : '' ?>>
    <summary><?= Html::encode(Yii::t('backend', 'Advanced search')) ?></summary>

    <?php $form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'mt-3']]); ?>
    <?php foreach (['movement_scope', 'document_number', 'applicant_id', 'move_reason', 'move_reason_other', 'movement_kind', 'remaining_family_register_status', 'moving_family_register_status', 'destination_address', 'destination_rt', 'destination_rw', 'destination_village_name', 'destination_district_name', 'destination_regency_name', 'destination_province_name', 'destination_postal_code', 'destination_phone', 'notes'] as $attribute): ?>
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
    </div>
    <?= Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</details>
