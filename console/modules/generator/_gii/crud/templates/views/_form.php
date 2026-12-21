<?php

use console\modules\generator\_gii\crud\Generator;

/** @var Generator $generator */

$attributes = $generator->getFormColumnNames();
$permission = $generator->permissionPrefix();
$withOptions = $generator->getOptionsAttributes($attributes) !== [];

echo "<?php\n";
?>

<?php if ($generator->usesSelect2($attributes)): ?>
use kartik\select2\Select2;
<?php endif; ?>
use <?= $generator->versionField !== null ? 'yii\bootstrap4\ActiveForm' : 'yii\widgets\ActiveForm' ?>;
use yii\helpers\Html;
<?php if ($generator->usesAjax($attributes)): ?>
use yii\helpers\Url;
<?php endif; ?>

/**
 * @var yii\web\View $this
 * @var <?= $generator->modelClass ?> $model
<?php if ($withOptions): ?>
 * @var array $options
<?php endif; ?>
 */
<?= "?>\n" ?>

<div class="<?= $generator->getControllerID() ?>-form">
    <?= '<?php $form = ActiveForm::begin([\'options\' => [\'class\' => ' . var_export($generator->formClass, true) . "]]); ?>\n" ?>
    <div class="card">
        <div class="card-body">
            <?= '<?= $form->errorSummary($model) ?>' . "\n" ?>

<?php if ($generator->versionField !== null): ?>
            <?= '<?php if (!$model->isNewRecord): ?>' . "\n" ?>
                <?= '<?= Html::hiddenInput(' . var_export($generator->versionField, true) . ', (string) $model->getAttribute(' . var_export($generator->lockAttribute, true) . ')) ?>' . "\n" ?>
            <?= '<?php endif; ?>' . "\n" ?>
<?php endif; ?>

<?php foreach ($attributes as $attribute): ?>
<?php $createOnly = $generator->versionField === null && in_array($attribute, $generator->modelClass::primaryKey(), true); ?>
<?php if ($createOnly): ?>
            <?= '<?php if ($model->isNewRecord): ?>' . "\n" ?>
<?php endif; ?>
            <?= '<?= ' . str_replace("\n", "\n            ", $generator->generateActiveField($attribute)) . " ?>\n" ?>
<?php if ($createOnly): ?>
            <?= '<?php endif; ?>' . "\n" ?>
<?php endif; ?>
<?php endforeach; ?>
        </div>
        <div class="card-footer d-flex flex-wrap align-items-center">
            <?= '<?= Html::submitButton(' . "\n" ?>
                $model->isNewRecord ? <?= $generator->generateString('Create') ?> : <?= $generator->generateString('Update') ?>,
                ['class' => [$model->isNewRecord ? 'btn btn-success' : 'btn btn-primary', 'mr-2', 'my-1', 'text-wrap']]
            ) <?= "?>\n" ?>
            <?= "<?php if (Yii::\$app->user->can('$permission.index')): ?>\n" ?>
                <?= '<?= Html::a(Yii::t(\'yii\', \'Cancel\'), [\'index\'], [\'class\' => \'btn btn-secondary my-1 text-wrap\']) ?>' . "\n" ?>
            <?= '<?php endif; ?>' . "\n" ?>
        </div>
    </div>
    <?= '<?php ActiveForm::end(); ?>' . "\n" ?>
</div>
