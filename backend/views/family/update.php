<?php

/**
 * @var yii\web\View $this
 * @var common\models\Family $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Update {modelClass}: ', [
    'modelClass' => Yii::t('backend', 'Family'),
]) . ' ' . $model->family_register_number;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Families'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->family_register_number, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('backend', 'Update');
?>
<div class="family-update">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
