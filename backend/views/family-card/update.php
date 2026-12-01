<?php

/**
 * @var yii\web\View $this
 * @var common\models\FamilyCard $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Update {modelClass}: ', [
    'modelClass' => 'Family Card',
]) . ' ' . $model->family_card_number;
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Family Cards'), 'url' => ['index']];
$this->params['breadcrumbs'][] = ['label' => $model->family_card_number, 'url' => ['view', 'id' => $model->id]];
$this->params['breadcrumbs'][] = Yii::t('backend', 'Update');
?>
<div class="family-card-update">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
