<?php

/**
 * @var yii\web\View $this
 * @var common\models\Province $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Province'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Provinces'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="province-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
