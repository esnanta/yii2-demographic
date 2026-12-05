<?php

/**
 * @var yii\web\View $this
 * @var common\models\Occupation $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Occupation'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Occupations'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="occupation-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
