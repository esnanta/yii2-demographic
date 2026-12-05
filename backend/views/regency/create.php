<?php

/**
 * @var yii\web\View $this
 * @var common\models\Regency $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Regency'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Regencies'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="regency-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
