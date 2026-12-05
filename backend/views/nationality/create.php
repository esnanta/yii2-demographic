<?php

/**
 * @var yii\web\View $this
 * @var common\models\Nationality $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Nationality'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Nationalities'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="nationality-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
