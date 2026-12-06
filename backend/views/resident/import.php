<?php

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\ResidentImportForm $model */
/** @var array|null $report */
/** @var string|null $token */
/** @var array|null $result */
/** @var array $columns */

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
                        <th><?= Html::encode(Yii::t('backend', 'Data number')) ?></th>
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
                <p><?= Html::encode(Yii::t('backend', 'Review all rows. The validated batch expires after 30 minutes and can be confirmed only once.')) ?></p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-striped">
                        <thead><tr>
                            <th><?= Html::encode(Yii::t('backend', 'Excel row')) ?></th>
                            <?php foreach ($columns as $column): ?>
                                <th><?= Html::encode($column) ?></th>
                            <?php endforeach; ?>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($report['rows'] as $row): ?>
                            <tr>
                                <td><?= Html::encode((string) $row['excelRow']) ?></td>
                                <?php foreach ($columns as $column): ?>
                                    <td class="text-break"><?= Html::encode((string) ($row['attributes'][$column] ?? '')) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?= Html::beginForm(['confirm-import'], 'post', ['class' => 'd-inline-block']) ?>
                <?= Html::hiddenInput('token', $token) ?>
                <?= Html::submitButton(Yii::t('backend', 'Confirm Import'), [
                    'class' => 'btn btn-success',
                    'data-confirm' => Yii::t('backend', 'Import all validated residents?'),
                ]) ?>
                <?= Html::endForm() ?>
                <?= Html::beginForm(['cancel-import'], 'post', ['class' => 'd-inline-block']) ?>
                <?= Html::hiddenInput('token', $token) ?>
                <?= Html::submitButton(Yii::t('yii', 'Cancel'), ['class' => 'btn btn-secondary']) ?>
                <?= Html::endForm() ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <?php $form = ActiveForm::begin(['action' => ['validate-import'], 'method' => 'post',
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
