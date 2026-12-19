<?php

/**
 * @var yii\web\View $this
 * @var common\models\Birth $model
 */

$this->title = Yii::t('backend', 'Create {modelClass}', ['modelClass' => Yii::t('backend', 'Birth')]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Births'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="birth-create">

    <?= $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
