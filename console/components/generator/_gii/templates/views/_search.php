<?php

use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/**
 * @var yii\web\View $this
 * @var yii\gii\generators\crud\Generator $generator
 */

echo "<?php\n";
?>

use yii\helpers\Html;
use yii\bootstrap4\ActiveForm;

/**
 * @var yii\web\View $this
 * @var <?php echo ltrim($generator->modelClass, '\\') ?> $model
 * @var array $options
 * @var yii\bootstrap4\ActiveForm $form
 */
?>

<div class="<?php echo Inflector::camel2id(StringHelper::basename($generator->modelClass)) ?>-search">

    <?php echo "<?php " ?>$form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?php echo "<?php echo " ?>$form->errorSummary($model) ?>
    <div class="row">
<?php
foreach ($generator->getColumnNames() as $attribute) {
    echo "        <div class=\"col-12 col-md-6 col-xl-4\"><?php echo " . $generator->generateActiveSearchField($attribute) . " ?></div>\n";
}
?>

    </div>
    <div class="form-group">
        <?php echo "<?php echo " ?>Html::submitButton(<?php echo $generator->generateString('Search') ?>, ['class' => 'btn btn-primary']) ?>
        <?php echo "<?php echo " ?>Html::a(<?php echo $generator->generateString('Reset') ?>, ['index'], ['class' => 'btn btn-secondary']) ?>
    </div>

    <?php echo "<?php " ?>ActiveForm::end(); ?>

</div>
