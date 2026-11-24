<?php
/**
 * @var yii\web\View $this
 * @var string $content
 */

$this->beginContent('@frontend/views/layouts/base.php');
?>
<div class="container-fluid">
    <?php echo $this->render('_content-messages') ?>
</div>
<?php echo $content ?>
<?php $this->endContent() ?>
