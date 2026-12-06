<?php
/**
 * @var yii\web\View $this
 * @var array $summary
 * @var array $populationStructure
 * @var array $eventTrends
 * @var array $socioeconomic
 * @var array $characteristics
 * @var array $familyComposition
 */

use yii\helpers\Html;

$this->title = Yii::t('frontend', 'Dashboard');
?>
<div class="site-index">
    <h1 class="h3 mb-3"><?php echo Html::encode($this->title) ?></h1>
    <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'Village demographic statistics as of {date}.', [
        'date' => Yii::$app->formatter->asDate($summary['asOf']),
    ])) ?></p>
    <?php echo $this->render('_dashboard/_summary', ['summary' => $summary]) ?>
    <?php echo $this->render('_dashboard/_population', ['populationStructure' => $populationStructure]) ?>
    <?php echo $this->render('_dashboard/_events', ['eventTrends' => $eventTrends]) ?>
    <?php echo $this->render('_dashboard/_distribution', ['socioeconomic' => $socioeconomic]) ?>
    <?php echo $this->render('_dashboard/_characteristics', ['characteristics' => $characteristics]) ?>
    <?php echo $this->render('_dashboard/_family', ['familyComposition' => $familyComposition]) ?>
</div>
