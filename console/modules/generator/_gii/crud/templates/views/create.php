<?php

use console\modules\generator\_gii\crud\Generator;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/**
 * @var yii\web\View $this
 * @var Generator $generator
 */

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

$this->title = <?php echo $generator->generateModelActionLabel('Create {modelClass}') ?>;
$this->params['breadcrumbs'][] = ['label' => <?php echo $generator->generateString(Inflector::pluralize(Inflector::camel2words(StringHelper::basename($generator->modelClass)))) ?>, 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="<?php echo Inflector::camel2id(StringHelper::basename($generator->modelClass)) ?>-create">

    <?= '<?= ' ?>$this->render('_form', [
        'model' => $model,
<?php if ($withOptions): ?>
        'options' => $options,
<?php endif; ?>
    ]) <?= "?>\n" ?>

</div>
