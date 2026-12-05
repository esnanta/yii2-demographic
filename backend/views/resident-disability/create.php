<?php

/**
 * @var yii\web\View $this
 * @var common\models\ResidentDisability $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Resident Disability'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Resident Disabilities'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="resident-disability-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
