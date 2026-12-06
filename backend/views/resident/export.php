<?php

use backend\models\ResidentExportForm;
use common\helpers\BloodTypeHelper;
use common\helpers\LifeStatusHelper;
use common\helpers\MaritalStatusHelper;
use common\helpers\SexCodeHelper;
use yii\bootstrap4\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var ResidentExportForm $model */
/** @var array|null $preview */
/** @var array $options */
/** @var array $limits */

$this->title = Yii::t('backend', 'Export Residents');
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Residents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$labels = $model->attributeLabels();
$primary = array_intersect_key($labels, ResidentExportForm::PRIMARY_FIELDS);
$columns = array_replace(array_fill_keys(ResidentExportForm::COLUMNS, ''), array_intersect_key($labels, array_flip(ResidentExportForm::COLUMNS)));
$dropdowns = [
    'sex_code' => SexCodeHelper::getList(),
    'blood_type' => BloodTypeHelper::getList(),
    'marital_status' => MaritalStatusHelper::getList() + ['unknown' => Yii::t('common', 'Unknown')],
    'life_status' => LifeStatusHelper::getList(),
] + $options;
?>
<div class="resident-export">
    <?php $form = ActiveForm::begin(['id' => 'resident-export-form', 'action' => ['preview-export'],
        'method' => 'post', 'enableClientValidation' => false]); ?>
    <?= $form->errorSummary($model) ?>
    <div class="card">
        <div class="card-header"><?= Html::encode(Yii::t('backend', 'Required primary filter')) ?></div>
        <div class="card-body row" id="resident-export-filters">
            <div class="col-md-4"><?= $form->field($model, 'primaryField')->dropDownList($primary, ['prompt' => Yii::t('backend', 'Select ...')]) ?></div>
            <?php foreach (['rangeStart', 'rangeEnd'] as $endpoint): ?>
                <div class="col-md-4"><?= $form->field($model, $endpoint)->input($model->primaryField === 'birth_date' ? 'date' : 'text', ['maxlength' => ResidentExportForm::PRIMARY_FIELDS[$model->primaryField] ?? 200, 'data-export-endpoint' => '1']) ?></div>
            <?php endforeach; ?>
            <div class="col-12">
                <details id="resident-export-optional" <?= array_filter($model->getAttributes(array_keys($dropdowns)), static fn ($value) => $value !== null && $value !== '') ? 'open' : '' ?>>
                    <summary class="mb-3"><?= Html::encode(Yii::t('backend', 'Optional filters')) ?></summary>
                    <div class="row">
                        <?php foreach ($dropdowns as $attribute => $items): ?>
                            <div class="col-md-4"><?= $form->field($model, $attribute)->dropDownList($items, ['prompt' => Yii::t('backend', 'All')]) ?></div>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><?= Html::encode(Yii::t('backend', 'Excel columns')) ?></div>
        <div class="card-body">
            <div class="form-check mb-3">
                <input type="checkbox" id="resident-export-all" class="form-check-input">
                <label for="resident-export-all" class="form-check-label"><?= Html::encode(Yii::t('backend', 'Select all')) ?></label>
            </div>
            <div id="resident-export-columns" class="row">
                <?php foreach ($columns as $attribute => $label): ?>
                    <?php $checkboxId = 'resident-export-column-' . $attribute; ?>
                    <div class="col-12 col-md-6 col-lg-4 mb-2">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input"
                                   id="<?= Html::encode($checkboxId) ?>"
                                   name="<?= Html::encode(Html::getInputName($model, 'selectedColumns')) ?>[]"
                                   value="<?= Html::encode($attribute) ?>"
                                   <?= in_array($attribute, $model->selectedColumns, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="<?= Html::encode($checkboxId) ?>"><?= Html::encode($label) ?></label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?= Html::error($model, 'selectedColumns', ['class' => 'text-danger']) ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><?= Html::encode(Yii::t('backend', 'Export summary')) ?></div>
        <div class="card-body" aria-live="polite">
            <?php foreach ([
                'count' => 'Matching residents', 'selected' => 'Selected columns', 'columns' => 'Total Excel columns',
                'cells' => 'Total Excel cells', 'maxrows' => 'Maximum residents', 'maxcells' => 'Maximum cells',
                'dynamic' => 'Current resident limit', 'quota' => 'Cell quota usage',
            ] as $key => $label): ?>
                <div class="row mb-1"><div class="col-sm-6"><?= Html::encode(Yii::t('backend', $label)) ?></div><div class="col-sm-6 font-weight-bold" id="resident-export-summary-<?= $key ?>"><?= Html::encode($key === 'count' && $preview !== null ? (($preview['countIsLowerBound'] ?? false) ? '≥ ' : '') . (string) $preview['residentCount'] : '—') ?></div></div>
            <?php endforeach; ?>
            <div class="progress mt-3 mb-2"><div id="resident-export-bar" class="progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="width:0%"></div></div>
            <p id="resident-export-status" class="mb-0"></p>
        </div>
        <div class="card-footer">
            <?= Html::submitButton(Yii::t('backend', 'Check Record Count'), ['class' => 'btn btn-primary', 'id' => 'resident-export-preview']) ?>
            <?= Html::a(Yii::t('backend', 'Reset'), ['export'], ['class' => 'btn btn-secondary']) ?>
            <?= Html::submitButton(Yii::t('backend', 'Download Excel'), [
                'class' => 'btn btn-success', 'id' => 'resident-export-download',
                'formaction' => \yii\helpers\Url::to(['download-export']), 'disabled' => true,
            ]) ?>
            <?php if (Yii::$app->user->can('resident.index')): ?>
                <?= Html::a(Yii::t('backend', 'Back to Residents'), ['index'], ['class' => 'btn btn-outline-secondary']) ?>
            <?php endif; ?>
        </div>
    </div>
    <?php ActiveForm::end(); ?>
</div>
<?php
$config = Json::htmlEncode([
    'fieldLengths' => ResidentExportForm::PRIMARY_FIELDS,
    'count' => $preview['residentCount'] ?? null,
    'lowerBound' => $preview['countIsLowerBound'] ?? false,
    'maxRows' => $limits['residentExportMaxRows'],
    'maxCells' => $limits['residentExportMaxCells'],
    'locale' => Yii::$app->language,
    'check' => Yii::t('backend', 'Check the record count first.'),
    'choose' => Yii::t('backend', 'Select at least one valid export column.'),
    'empty' => Yii::t('backend', 'No matching residents.'),
    'allowed' => Yii::t('backend', 'Ready to export.'),
    'over' => Yii::t('backend', 'Export limit exceeded. Reduce columns or narrow filters.'),
]);
$this->registerJs(<<<JS
(function () {
    const config = {$config};
    const form = document.getElementById('resident-export-form');
    const filters = document.getElementById('resident-export-filters');
    const all = document.getElementById('resident-export-all');
    const boxes = Array.from(document.querySelectorAll('#resident-export-columns input[type=checkbox]'));
    const download = document.getElementById('resident-export-download');
    const bar = document.getElementById('resident-export-bar');
    let count = config.count;
    let lower = config.lowerBound;
    const format = new Intl.NumberFormat(config.locale.replace('_', '-'), {maximumFractionDigits: 2});
    function put(key, value) {
        document.getElementById('resident-export-summary-' + key).textContent = value;
    }
    function update() {
        const selected = boxes.filter(box => box.checked).length;
        const columns = selected + 1;
        const max = Math.max(0, Math.min(config.maxRows, Math.floor(config.maxCells / columns) - 1));
        const cells = count === null ? null : (count + 1) * columns;
        const quota = cells === null ? null : 100 * cells / config.maxCells;
        const prefix = lower ? '≥ ' : '';
        const allowed = selected > 0 && count !== null && !lower && count > 0 && count <= max;
        all.checked = selected === boxes.length;
        all.indeterminate = selected > 0 && selected < boxes.length;
        put('count', count === null ? '—' : prefix + format.format(count));
        put('selected', format.format(selected));
        put('columns', format.format(columns));
        put('cells', cells === null ? '—' : prefix + format.format(cells));
        put('maxrows', format.format(config.maxRows));
        put('maxcells', format.format(config.maxCells));
        put('dynamic', format.format(max));
        put('quota', quota === null ? '—' : prefix + format.format(quota) + '%');
        const width = Math.min(100, quota || 0);
        bar.style.width = width + '%';
        bar.setAttribute('aria-valuenow', String(width));
        bar.classList.toggle('bg-danger', quota !== null && (quota > 100 || count > max));
        download.disabled = !allowed;
        put('status', selected === 0 ? config.choose : count === null ? config.check :
            count === 0 ? config.empty : allowed ? config.allowed : config.over);
    }
    const primary = document.getElementById('residentexportform-primaryfield');
    function configureEndpoints(clear) {
        document.querySelectorAll('[data-export-endpoint]').forEach(input => {
            if (clear) input.value = '';
            input.type = primary.value === 'birth_date' ? 'date' : 'text';
            input.maxLength = config.fieldLengths[primary.value] || 200;
            input.inputMode = primary.value === 'identity_number' ? 'numeric' : 'text';
            input.required = true;
        });
    }
    primary.addEventListener('change', () => configureEndpoints(true));
    configureEndpoints(false);
    function invalidate() { count = null; lower = false; update(); }
    filters.addEventListener('input', invalidate);
    filters.addEventListener('change', invalidate);
    boxes.forEach(box => box.addEventListener('change', update));
    all.addEventListener('change', function () { boxes.forEach(box => box.checked = all.checked); update(); });
    form.addEventListener('submit', function (event) {
        if (event.submitter === download && download.disabled) event.preventDefault();
    });
    update();
})();
JS);
?>
