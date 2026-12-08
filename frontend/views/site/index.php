<?php
/**
 * @var yii\web\View $this
 * @var array $summary
 * @var array $indicators
 * @var array $eventTrends
 */

use yii\helpers\Html;

$this->title = Yii::t('frontend', 'Dashboard');
$this->render('_dashboard/_plot');
?>
<div class="site-index">
    <h1 class="h3 mb-3"><?php echo Html::encode($this->title) ?></h1>
    <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'Village demographic statistics as of {date}.', [
        'date' => Yii::$app->formatter->asDate($summary['asOf']),
    ])) ?></p>
    <?php echo $this->render('_dashboard/_narrative', ['summary' => $summary, 'indicators' => $indicators]) ?>
    <?php echo $this->render('_dashboard/_summary', ['summary' => $summary]) ?>
    <?php echo $this->render('_dashboard/_events', ['eventTrends' => $eventTrends]) ?>
</div>
