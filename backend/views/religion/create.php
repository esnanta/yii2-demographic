<?php

/**
 * @var yii\web\View $this
 * @var common\models\Religion $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Religion'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Religions'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="religion-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
