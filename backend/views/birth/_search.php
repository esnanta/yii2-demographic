<?php

use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var backend\models\search\BirthSearch $model
 */

$advancedValues = $model->getAttributes(['issued_date_from', 'issued_date_to', 'mother_birth_date_from', 'mother_birth_date_to', 'father_birth_date_from', 'father_birth_date_to', 'informant_birth_date_from', 'informant_birth_date_to']);
$open = array_filter($advancedValues, static fn ($value): bool => $value !== null && $value !== '') !== [];
?>

<details class="p-3" <?= $open ? 'open' : '' ?>>
    <summary><?= Html::encode(Yii::t('backend', 'Advanced search')) ?></summary>

    <?php $form = ActiveForm::begin(['action' => ['index'], 'method' => 'get', 'options' => ['class' => 'mt-3']]); ?>
    <?php foreach (['document_number', 'family_id', 'head_of_family_name', 'resident_id', 'family_member_id', 'birth_time', 'birth_type', 'birth_weight', 'birth_length', 'birth_order', 'mother_id', 'mother_name', 'mother_identity_number', 'mother_occupation', 'mother_address', 'father_id', 'father_name', 'father_identity_number', 'father_occupation', 'father_address', 'informant_id', 'informant_name', 'informant_identity_number', 'informant_occupation', 'informant_address', 'notes'] as $attribute): ?>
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
    </div>
    <?= Html::submitButton(Yii::t('backend', 'Search'), ['class' => 'btn btn-primary']) ?>
    <?php ActiveForm::end(); ?>
</details>
