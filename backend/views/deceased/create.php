<?php

/**
 * @var yii\web\View $this
 * @var common\models\Deceased $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Deceased'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Deceaseds'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="deceased-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
