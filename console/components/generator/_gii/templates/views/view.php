<?php

use yii\helpers\Inflector;
use yii\helpers\StringHelper;

/**
 * @var yii\web\View $this
 * @var yii\gii\generators\crud\Generator $generator
 */

$urlParams = $generator->generateUrlParams();
$permission = lcfirst(StringHelper::basename($generator->modelClass));

echo "<?php\n";
?>

use yii\helpers\Html;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var <?php echo ltrim($generator->modelClass, '\\') ?> $model
 */

$this->title = $model-><?php echo $generator->getNameAttribute() ?>;
$this->params['breadcrumbs'][] = ['label' => <?php echo $generator->generateString(Inflector::pluralize(Inflector::camel2words(StringHelper::basename($generator->modelClass)))) ?>, 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="<?php echo Inflector::camel2id(StringHelper::basename($generator->modelClass)) ?>-view">
    <div class="card">
        <div class="card-header">
            <?= "<?php if (Yii::\$app->user->can('{$permission}.index')): ?>" ?>
            <?php echo "<?php echo " ?>Html::a(Yii::t('yii', 'Back'), ['index'], ['class' => 'btn btn-secondary']) ?>
            <?= '<?php endif; ?>' ?>
            <?= "<?php if (Yii::\$app->user->can('{$permission}.update', ['model' => \$model])): ?>" ?>
            <?php echo "<?php echo " ?>Html::a(<?php echo $generator->generateString('Update') ?>, ['update', <?php echo $urlParams ?>], ['class' => 'btn btn-primary']) ?>
            <?= '<?php endif; ?>' ?>
            <?= "<?php if (Yii::\$app->user->can('{$permission}.delete', ['model' => \$model])): ?>" ?>
            <?php echo "<?php echo " ?>Html::a(<?php echo $generator->generateString('Delete') ?>, ['delete', <?php echo $urlParams ?>], [
                'class' => 'btn btn-danger',
                'data' => [
                    'confirm' => <?php echo $generator->generateString('Are you sure you want to delete this item?') ?>,
                    'method' => 'post',
                    'params' => ['verlock' => $model->verlock],
                ],
            ]) ?>
            <?= '<?php endif; ?>' ?>
        </div>
        <div class="card-body">
            <?php echo "<?php echo " ?>DetailView::widget([
                'model' => $model,
                'options' => [
                    'class' => 'table table-striped table-bordered detail-view',
                    'style' => 'width: 100%; table-layout: fixed; white-space: normal; overflow-wrap: anywhere;',
                ],
                'attributes' => [
                    <?php
                    foreach ($generator->getDisplayColumnNames() as $name) {
                        $value = $generator->valueExpression($name);
                        if ($value !== null) {
                            echo "['attribute' => '$name', 'value' => $value],\n                    ";
                        } else {
                            $format = $generator->generateColumnFormat($generator->getTableSchema()->columns[$name]);
                            echo "'" . $name . ($format === 'text' ? "" : ":" . $format) . "',\n                    ";
                        }
                    }
                    ?>

                ],
            ]) ?>
        </div>
    </div>
</div>
