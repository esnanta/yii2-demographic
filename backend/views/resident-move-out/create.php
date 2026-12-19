<?php

/**
 * @var yii\web\View $this
 * @var common\models\ResidentMoveOut $model
 */

$this->title = Yii::t('backend', 'Create {modelClass}', ['modelClass' => Yii::t('backend', 'Resident Move Out')]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Resident Move Outs'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="resident-move-out-create">

    <?= $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
