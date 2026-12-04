<?php

use yii\helpers\Html;
use yii\helpers\Url;
use kartik\depdrop\DepDrop;
use kartik\select2\Select2;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var common\models\Family $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="family-form">
    <?php $form = ActiveForm::begin(); ?>
        <div class="card">
            <div class="card-body">
                <?php echo $form->errorSummary($model); ?>
                <?php if (!$model->isNewRecord): ?>
                    <?php echo Html::activeHiddenInput($model, 'verlock'); ?>
                <?php endif; ?>

                <?php if ($model->isNewRecord): ?>
                    <?= $form->field($model, 'head_id')->widget(\backend\widgets\ReferenceSelect::class, ['data' => $options['head_id'], 'route' => ['/resident/reference-search']]) ?>
                <?php else: ?>
                    <div class="form-group">
                        <label><?= Html::encode($model->getAttributeLabel('head_id')) ?></label>
                        <p class="form-control-plaintext"><?= Html::encode($options['head_id'][$model->head_id] ?? ($model->head_id === null ? Yii::t('common', 'Unknown') : '#' . $model->head_id)) ?></p>
                        <small class="text-muted"><?= Html::encode(Yii::t('common', 'Use the change head action to replace the family head.')) ?></small>
                    </div>
                <?php endif; ?>
                <?php echo $form->field($model, 'family_register_number')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'address')->textarea(['rows' => 6]) ?>
                <?php echo $form->field($model, 'rt')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'rw')->textInput(['maxlength' => true]) ?>
                <?php if ($options['dependent_geography']): ?>
                <p class="text-danger d-none" role="alert" data-geography-error><?php echo Html::encode(Yii::t('common', 'Unable to load regions. Select the parent region again before saving.')) ?></p>
                <?php echo $form->field($model, 'province_id')->widget(Select2::class, [
                    'bsVersion' => '4.x',
                    'data' => $options['province_id'],
                    'options' => ['placeholder' => Yii::t('backend', 'Select ...')],
                    'pluginOptions' => ['allowClear' => true],
                ]) ?>
                <?php echo Html::hiddenInput(Html::getInputName($model, 'regency_id'), '') ?>
                <?php echo $form->field($model, 'regency_id')->widget(DepDrop::class, [
                    'bsVersion' => '4.x',
                    'type' => DepDrop::TYPE_SELECT2,
                    'data' => $options['regency_id'],
                    'options' => ['placeholder' => Yii::t('backend', 'Select ...')],
                    'select2Options' => ['bsVersion' => '4.x', 'pluginOptions' => ['allowClear' => true]],
                    'pluginOptions' => [
                        'depends' => [Html::getInputId($model, 'province_id')],
                        'url' => Url::to(['/regency/reference-options']),
                        'initialize' => false,
                        'placeholder' => Yii::t('backend', 'Select ...'),
                        'ajaxSettings' => [
                            'headers' => ['X-CSRF-Token' => Yii::$app->request->getCsrfToken()],
                        ],
                    ],
                ]) ?>
                <?php echo Html::hiddenInput(Html::getInputName($model, 'district_id'), '') ?>
                <?php echo $form->field($model, 'district_id')->widget(DepDrop::class, [
                    'bsVersion' => '4.x',
                    'type' => DepDrop::TYPE_SELECT2,
                    'data' => $options['district_id'],
                    'options' => ['placeholder' => Yii::t('backend', 'Select ...')],
                    'select2Options' => ['bsVersion' => '4.x', 'pluginOptions' => ['allowClear' => true]],
                    'pluginOptions' => [
                        'depends' => [Html::getInputId($model, 'regency_id')],
                        'url' => Url::to(['/district/reference-options']),
                        'initialize' => false,
                        'placeholder' => Yii::t('backend', 'Select ...'),
                        'ajaxSettings' => [
                            'headers' => ['X-CSRF-Token' => Yii::$app->request->getCsrfToken()],
                        ],
                    ],
                ]) ?>
                <?php echo Html::hiddenInput(Html::getInputName($model, 'village_id'), '') ?>
                <?php echo $form->field($model, 'village_id')->widget(DepDrop::class, [
                    'bsVersion' => '4.x',
                    'type' => DepDrop::TYPE_SELECT2,
                    'data' => $options['village_id'],
                    'options' => ['placeholder' => Yii::t('backend', 'Select ...')],
                    'select2Options' => ['bsVersion' => '4.x', 'pluginOptions' => ['allowClear' => true]],
                    'pluginOptions' => [
                        'depends' => [Html::getInputId($model, 'district_id')],
                        'url' => Url::to(['/village/reference-options']),
                        'initialize' => false,
                        'placeholder' => Yii::t('backend', 'Select ...'),
                        'ajaxSettings' => [
                            'headers' => ['X-CSRF-Token' => Yii::$app->request->getCsrfToken()],
                        ],
                    ],
                ]) ?>
                <?php else: ?>
                    <p class="text-warning"><?php echo Html::encode(Yii::t('common', 'Review the geographic selections before saving. Some stored selections do not have matching parent regions.')) ?></p>
                    <?php echo $form->field($model, 'province_id')->dropDownList($options['province_id'], ['prompt' => '']) ?>
                    <?php echo $form->field($model, 'regency_id')->dropDownList($options['regency_id'], ['prompt' => '']) ?>
                    <?php echo $form->field($model, 'district_id')->dropDownList($options['district_id'], ['prompt' => '']) ?>
                    <?php echo $form->field($model, 'village_id')->dropDownList($options['village_id'], ['prompt' => '']) ?>
                <?php endif; ?>
                <?php echo $form->field($model, 'postal_code')->textInput(['maxlength' => true]) ?>
                <?php echo $form->field($model, 'issued_date')->input('date') ?>
                <?php echo $form->field($model, 'notes')->textarea(['rows' => 6]) ?>
                
            </div>
            <div class="card-footer">
                <?php echo Html::submitButton($model->isNewRecord ? Yii::t('backend', 'Create') : Yii::t('backend', 'Update'), ['class' => $model->isNewRecord ? 'btn btn-success' : 'btn btn-primary']) ?>
                <?php if (Yii::$app->user->can('family.index')): ?>
                    <?= Html::a(Yii::t('yii', 'Cancel'), ['index'], ['class' => 'btn btn-secondary ml-2']) ?>
                <?php endif; ?>
            </div>
        </div>
    <?php ActiveForm::end(); ?>
    <?php if ($options['dependent_geography']) {
        // Guard against submitting cleared/loading children while an AJAX request is in flight.
        $formSelector = \yii\helpers\Json::htmlEncode('#' . $form->id);
        $fieldSelector = \yii\helpers\Json::htmlEncode(implode(', ', array_map(
            static fn ($attribute) => '#' . Html::getInputId($model, $attribute),
            ['regency_id', 'district_id', 'village_id']
        )));
        $this->registerJs(<<<JS
(function () {
    var form = $({$formSelector});
    var fields = form.find({$fieldSelector});
    function refreshState() {
        var pending = false, failed = false;
        fields.each(function () {
            pending = pending || !!$(this).data('geoPending');
            failed = failed || !!$(this).data('geoFailed');
        });
        form.find(':submit').prop('disabled', pending || failed);
        form.find('[data-geography-error]').toggleClass('d-none', !failed);
        return !pending && !failed;
    }
    fields.on('depdrop:beforeChange', function (event, parentId, value, initial, xhr) {
        var field = $(this), previous = field.data('geoPending');
        field.data('geoPending', xhr).removeData('geoFailed');
        if (previous && previous !== xhr) {
            previous.abort();
        }
        refreshState();
    }).on('depdrop:error', function (event, parentId, value, initial, xhr) {
        if ($(this).data('geoPending') === xhr) {
            $(this).data('geoFailed', true);
        }
    }).on('depdrop:afterChange', function (event, parentId, value, initial, xhr) {
        if ($(this).data('geoPending') === xhr) {
            $(this).removeData('geoPending');
        }
        refreshState();
    });
    form.on('beforeSubmit', function () { return refreshState(); });
})();
JS);
    } ?>
</div>
