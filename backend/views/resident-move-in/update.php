<?php

/**
 * @var yii\web\View $this
 * @var common\models\ResidentMoveIn $model
 * @var array $options
 */

$label = $model->id ?? (string) $model->getPrimaryKey();
$this->title = rtrim(Yii::t('backend', 'Update {modelClass}: ', ['modelClass' => Yii::t('backend', 'Resident Move In')])) . ' ' . $label;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Resident Move Ins'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $label, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('backend', 'Update');
?>
<div class="resident-move-in-update">

    <?= $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
