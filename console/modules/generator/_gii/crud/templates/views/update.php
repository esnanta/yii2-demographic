<?php

use console\modules\generator\_gii\crud\Generator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/**
 * @var yii\web\View $this
 * @var Generator $generator
 */

$urlParams = $generator->generateUrlParams();

$withOptions = $generator->getOptionsAttributes($generator->getFormColumnNames()) !== [];

echo "<?php\n";
?>

/**
 * @var yii\web\View $this
 * @var <?php echo ltrim($generator->modelClass, '\\') ?> $model
<?php if ($withOptions): ?>
 * @var array $options
<?php endif; ?>
 */

$label = $model-><?= $generator->getNameAttribute() ?> ?? implode(', ', $model->getPrimaryKey(true));
$this->title = rtrim(<?= $generator->generateModelActionLabel('Update {modelClass}: ') ?>) . ' ' . $label;
$this->params['breadcrumbs'][] = ['label' => <?php echo $generator->generateString(Inflector::pluralize(Inflector::camel2words(StringHelper::basename($generator->modelClass)))) ?>, 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $label, 'url' => ['view', <?php echo $urlParams ?>]];
$this->params['breadcrumbs'][] = <?php echo $generator->generateString('Update') ?>;
?>
<div class="<?php echo Inflector::camel2id(StringHelper::basename($generator->modelClass)) ?>-update">

    <?= '<?= ' ?>$this->render('_form', [
        'model' => $model,
<?php if ($withOptions): ?>
        'options' => $options,
<?php endif; ?>
    ]) <?= "?>\n" ?>

</div>
