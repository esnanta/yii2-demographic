<?php

/**
 * @var yii\web\View $this
 * @var common\models\Disability $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Disability'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Disabilities'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="disability-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
