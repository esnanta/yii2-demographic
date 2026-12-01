<?php

/**
 * @var yii\web\View $this
 * @var common\models\Village $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => 'Village',
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Villages'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="village-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
