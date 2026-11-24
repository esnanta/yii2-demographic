<?php
/**
 * @var yii\web\View $this
 * @var string $content
 */

use frontend\assets\FrontendAsset;
use yii\helpers\Html;

FrontendAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?php echo Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="<?php echo Html::encode(Yii::$app->charset) ?>"/>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?php echo Html::encode(Yii::getAlias('@web/favicon.ico')) ?>">
    <title><?php echo Html::encode($this->title) ?></title>
    <?php echo Html::csrfMetaTags() ?>
    <?php $this->head() ?>
</head>
<body class="sidebar-mini d-flex flex-column h-100">
<?php $this->beginBody() ?>
<?php echo $content ?>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>
