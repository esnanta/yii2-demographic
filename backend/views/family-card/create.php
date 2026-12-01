<?php

/**
 * @var yii\web\View $this
 * @var common\models\FamilyCard $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => 'Family Card',
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Family Cards'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-card-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
