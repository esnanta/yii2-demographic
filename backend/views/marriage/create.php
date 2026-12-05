<?php

/**
 * @var yii\web\View $this
 * @var common\models\Marriage $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Marriage'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Marriages'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="marriage-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
