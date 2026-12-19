<?php
/**
 * @var yii\web\View $this
 * @var string $asOf
 * @var array $socioeconomic
 * @var array $characteristics
 */

use yii\helpers\Html;

$this->title = Yii::t('frontend', 'Socioeconomic');
$this->render('_dashboard/_plot');
?>
<div class="site-socioeconomic">
    <h1 class="h3 mb-3"><?php echo Html::encode($this->title) ?></h1>
    <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'Village demographic statistics as of {date}.', [
        'date' => Yii::$app->formatter->asDate($asOf),
    ])) ?></p>
    <?php echo $this->render('_dashboard/_distribution', ['socioeconomic' => $socioeconomic]) ?>
    <?php echo $this->render('_dashboard/_characteristics', ['characteristics' => $characteristics]) ?>
</div>
