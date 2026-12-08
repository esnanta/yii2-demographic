<?php
/**
 * @var yii\web\View $this
 * @var array $narrative
 */

use yii\helpers\Html;

?>
<section class="card" id="dashboard-narrative" aria-labelledby="dashboard-narrative-heading">
    <div class="card-header">
        <h2 class="card-title" id="dashboard-narrative-heading"><?php echo Html::encode(Yii::t('frontend', 'Demographic overview')) ?></h2>
    </div>
    <div class="card-body">
        <p class="mb-0"><?php echo Html::encode($narrative['text']) ?></p>
        <?php foreach ($narrative['notes'] as $note): ?>
            <p class="small text-muted mb-0 mt-2"><?php echo Html::encode($note) ?></p>
        <?php endforeach ?>
    </div>
</section>
