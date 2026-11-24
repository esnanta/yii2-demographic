<?php
/**
 * @var yii\web\View $this
 */

use yii\helpers\Html;

$this->title = Yii::t('frontend', 'Dashboard');
?>
<div class="site-index">
    <h1 class="h3 mb-3"><?php echo Html::encode($this->title) ?></h1>

    <div class="card">
        <div class="card-body">
            <p class="mb-0"><?php echo Html::encode(Yii::t('frontend', 'Demographic data will be displayed here when available.')) ?></p>
        </div>
    </div>
</div>
