<?php

use yii\bootstrap4\Alert;
use yii\bootstrap4\Breadcrumbs;
use yii\helpers\ArrayHelper;

/** @var yii\web\View $this */

$breadcrumbs = $this->params['breadcrumbs'] ?? [];
$alert = Yii::$app->session->getFlash('alert');
?>
<?php if (!empty($breadcrumbs)): ?>
    <?php echo Breadcrumbs::widget([
        'links' => $breadcrumbs,
        'options' => ['class' => 'breadcrumb bg-transparent px-0'],
    ]) ?>
<?php endif; ?>

<?php if ($alert !== null): ?>
    <?php echo Alert::widget([
        'body' => ArrayHelper::getValue($alert, 'body'),
        'options' => ArrayHelper::getValue($alert, 'options', []),
    ]) ?>
<?php endif; ?>
