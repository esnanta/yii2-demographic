<?php

/**
 * @var yii\web\View $this
 * @var common\models\FamilyMember $model
 * @var array $options
 */

$this->title = Yii::t('backend', 'Create {modelClass}', [
    'modelClass' => Yii::t('backend', 'Family Member'),
]);
$this->params['breadcrumbs'][] = ['label' => Yii::t('backend', 'Family Members'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="family-member-create">

    <?php echo $this->render('_form', [
        'model' => $model,
        'options' => $options,
    ]) ?>

</div>
