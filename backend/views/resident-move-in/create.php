<?php

/**
 * @var yii\web\View $this
 * @var common\models\ResidentMoveIn $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', ['modelClass' => Yii::t('backend', 'Resident Move In')]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Resident Move Ins'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="resident-move-in-create">

    <?= $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
