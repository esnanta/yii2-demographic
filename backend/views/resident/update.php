<?php

/**
 * @var yii\web\View $this
 * @var common\models\Resident $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Update {modelClass}: ', [
    'modelClass' => Yii::t('backend', 'Resident'),
]) . ' ' . $model->resident_name;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Residents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->resident_name, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('backend', 'Update');
?>
<div class="resident-update">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
