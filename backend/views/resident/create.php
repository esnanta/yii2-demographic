<?php

/**
 * @var yii\web\View $this
 * @var common\models\Resident $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Resident'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Residents'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="resident-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
