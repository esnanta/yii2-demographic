<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\ResidentImportForm $model */
/** @var array|null $report */
/** @var string|null $token */
/** @var array|null $result */

$this->title = Yii::t('backend', 'Import Residents');
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Residents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$errors = $result['errors'] ?? $report['errors'] ?? [];
?>
<div class="resident-import">
    <div class="card">
        <div class="card-body">
            <p><?= Html::encode(Yii::t('backend', 'Download the template, complete the Residents sheet, then validate the XLSX file before confirming. Maximum 500 residents and 5 MB.')) ?></p>
            <p><?= Html::encode(Yii::t('backend', 'Import creates new residents only. Use text for 16-digit identity numbers and YYYY-MM-DD dates. Do not change headers or use formulas.')) ?></p>
            <p><?= Html::encode(Yii::t('backend', 'All rows must pass validation. Any save failure rolls back the whole batch. If another operator changes conflicting data, validate a new file before retrying.')) ?></p>
            <p><?= Html::encode(Yii::t('backend', 'Residents without identity numbers can be duplicated by uploading a new batch. Check the database before retrying an import with an uncertain result.')) ?></p>
            <?= Html::a(Yii::t('backend', 'Download Template'), ['download-template'], ['class' => 'btn btn-outline-primary']) ?>
            <?php if (Yii::$app->user->can('resident.index')): ?>
                <?= Html::a(Yii::t('backend', 'Back to Residents'), ['index'], ['class' => 'btn btn-secondary']) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($result !== null): ?>
        <div class="alert alert-danger" role="alert">
            <?= Html::encode(Yii::t('backend', !empty($result['outcomeUnknown'])
                ? 'The import outcome is uncertain. Check the database before uploading again.'
                : 'Import was not completed. Validate a new file before retrying.')) ?>
        </div>
    <?php endif; ?>

    <?php if ($report !== null): ?>
        <div class="card">
            <div class="card-header"><?= Html::encode(Yii::t('backend', 'Validation summary')) ?></div>
            <div class="card-body">
                <?= Html::encode(Yii::t('backend', 'Total: {total}; Valid: {valid}; Invalid: {invalid}; Errors: {errors}', [
                    'total' => $report['total'], 'valid' => $report['valid'],
                    'invalid' => $report['invalid'], 'errors' => count($report['errors']),
                ])) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="card">
            <div class="card-header"><?= Html::encode(Yii::t('backend', 'Validation and import errors')) ?></div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead><tr>
                        <th><?= Html::encode(Yii::t('backend', 'No')) ?></th>
                        <th><?= Html::encode(Yii::t('backend', 'Excel row')) ?></th>
                        <th><?= Html::encode(Yii::t('backend', 'Column')) ?></th>
                        <th><?= Html::encode(Yii::t('backend', 'Error')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($errors as $error): ?>
                        <tr>
                            <td><?= Html::encode((string) ($error['number'] ?? '—')) ?></td>
                            <td><?= Html::encode((string) ($error['excelRow'] ?? '—')) ?></td>
                            <td><?= Html::encode((string) ($error['field'] ?? '—')) ?></td>
                            <td class="text-break"><?= Html::encode($error['message']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($token !== null && $report !== null && $report['errors'] === []): ?>
        <div class="card">
            <div class="card-header"><?= Html::encode(Yii::t('backend', 'Read-only preview')) ?></div>
            <div class="card-body">
                <?php $previewRows = array_slice($report['rows'], 0, 10); ?>
                <p><?= Html::encode(Yii::t('backend', 'Showing {shown} of {total} validated residents. Confirmation imports all validated rows, not just the preview.', [
                    'shown' => count($previewRows), 'total' => $report['total'],
                ])) ?></p>
                <p><?= Html::encode(Yii::t('backend', 'The validated batch expires after 30 minutes and can be confirmed only once.')) ?></p>
                <div class="mb-3">
                    <?= Html::beginForm(['confirm-import'], 'post', ['class' => 'd-inline-block mb-1', 'id' => 'resident-import-confirm']) ?>
                    <?= Html::hiddenInput('token', $token) ?>
                    <?= Html::submitButton(Yii::t('backend', 'Confirm Import'), [
                        'class' => 'btn btn-success',
                        'data-import-confirm' => Yii::t('backend', 'Import all validated residents?'),
                    ]) ?>
                    <?= Html::endForm() ?>
                    <?= Html::beginForm(['cancel-import'], 'post', ['class' => 'd-inline-block mb-1']) ?>
                    <?= Html::hiddenInput('token', $token) ?>
                    <?= Html::submitButton(Yii::t('yii', 'Cancel'), ['class' => 'btn btn-secondary']) ?>
                    <?= Html::endForm() ?>
                </div>
                <table class="resident-import-preview table table-sm table-bordered table-striped w-100 text-wrap text-break" style="table-layout: fixed;">
                    <colgroup>
                        <col style="width: 8%;">
                        <col style="width: 28%;">
                        <col>
                        <col style="width: 18%;">
                        <col style="width: 22%;">
                    </colgroup>
                    <thead><tr>
                        <th scope="col"><?= Html::encode(Yii::t('backend', 'No')) ?></th>
                        <th scope="col"><?= Html::encode(Yii::t('common', 'Identity Number')) ?></th>
                        <th scope="col"><?= Html::encode(Yii::t('common', 'Resident Name')) ?></th>
                        <th scope="col"><?= Html::encode(Yii::t('common', 'Sex Code')) ?></th>
                        <th scope="col"><?= Html::encode(Yii::t('common', 'Birth Date')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($previewRows as $row): ?>
                        <tr>
                            <td><?= Html::encode((string) $row['number']) ?></td>
                            <td><?= Html::encode((string) ($row['attributes']['identity_number'] ?? '')) ?></td>
                            <td><?= Html::encode((string) ($row['attributes']['resident_name'] ?? '')) ?></td>
                            <td><?= Html::encode(isset($row['attributes']['sex_code'])
                                ? \common\helpers\SexCodeHelper::getLabel((int) $row['attributes']['sex_code']) : '') ?></td>
                            <td><?= Html::encode((string) ($row['attributes']['birth_date'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <?php $form = ActiveForm::begin(['id' => 'resident-import-validate', 'action' => ['validate-import'], 'method' => 'post',
                'options' => ['enctype' => 'multipart/form-data']]); ?>
            <div class="card-body">
                <?= $form->field($model, 'file')->fileInput(['accept' => '.xlsx']) ?>
            </div>
            <div class="card-footer">
                <?= Html::submitButton(Yii::t('backend', 'Validate File'), ['class' => 'btn btn-primary']) ?>
            </div>
            <?php ActiveForm::end(); ?>
        </div>
    <?php endif; ?>
</div>

<div id="resident-import-progress" class="d-none position-fixed align-items-center justify-content-center" style="inset: 0; z-index: 2000; background: rgba(0, 0, 0, .55);" role="status" aria-live="polite" tabindex="-1">
    <div class="card m-3 p-4 shadow" style="width: 32rem; max-width: calc(100% - 2rem);">
        <h5 id="resident-import-progress-title" class="mb-3"></h5>
        <div class="progress mb-3" aria-label="<?= Html::encode(Yii::t('backend', 'Processing')) ?>">
            <div class="progress-bar progress-bar-striped progress-bar-animated w-100"></div>
        </div>
        <p class="mb-0"><?= Html::encode(Yii::t('backend', 'Please do not close or reload this page until processing finishes.')) ?></p>
    </div>
</div>
<?php
$validationMessage = \yii\helpers\Json::htmlEncode(Yii::t('backend', 'Validating resident file...'));
$importMessage = \yii\helpers\Json::htmlEncode(Yii::t('backend', 'Importing residents...'));
$this->registerJs(<<<JS
(function () {
    const overlay = document.getElementById('resident-import-progress');
    const title = document.getElementById('resident-import-progress-title');
    let busy = false;
    let frozen = [];
    let priorOverflow = '';
    let previousFocus = null;

    function reset() {
        if (!busy) return;
        busy = false;
        overlay.classList.remove('d-flex');
        overlay.classList.add('d-none');
        frozen.forEach(function (element) { element.inert = false; });
        frozen = [];
        document.body.style.overflow = priorOverflow;
        if (previousFocus && previousFocus.isConnected) previousFocus.focus();
    }

    function submit(form, message) {
        if (busy) return false;
        busy = true;
        previousFocus = document.activeElement;
        title.textContent = message;
        overlay.classList.remove('d-none');
        overlay.classList.add('d-flex');
        priorOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        // Move the status layer outside the layout so the entire layout can be made inert.
        document.body.appendChild(overlay);
        Array.from(document.body.children).forEach(function (element) {
            if (element !== overlay && !element.inert && !['SCRIPT', 'STYLE', 'LINK'].includes(element.tagName)) {
                element.inert = true;
                frozen.push(element);
            }
        });
        overlay.focus();
        // Allow a paint before native submission; preserve the file and CSRF form fields.
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                HTMLFormElement.prototype.submit.call(form);
            });
        });
        return false;
    }

    const validation = document.getElementById('resident-import-validate');
    if (validation) {
        // Yii ActiveForm fires beforeSubmit only after client validation succeeds.
        $(validation).on('beforeSubmit', function () {
            return submit(validation, {$validationMessage});
        });
    }
    const confirmation = document.getElementById('resident-import-confirm');
    if (confirmation) {
        confirmation.addEventListener('submit', function (event) {
            event.preventDefault();
            if (busy) return;
            const button = confirmation.querySelector('[data-import-confirm]');
            if (window.confirm(button.dataset.importConfirm)) submit(confirmation, {$importMessage});
        });
    }
    window.addEventListener('pageshow', reset);
})();
JS);
?>
