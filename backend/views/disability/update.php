<?php

/**
 * @var yii\web\View $this
 * @var common\models\Disability $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Update {modelClass}: ', [
    'modelClass' => Yii::t('backend', 'Disability'),
]) . ' ' . $model->title;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Disabilities'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->title, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('backend', 'Update');
?>
<div class="disability-update">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
