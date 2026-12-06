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

use common\assets\Flot;
use yii\helpers\Html;

$this->title = Yii::t('frontend', 'Dashboard');
Flot::register($this);
$this->registerJs(<<<'JS'
(function () {
    window.demographicDashboardPlot = function (container, series, options) {
        var element = container[0];
        var fallback = container.closest('.card-body').find('details');
        if (typeof $.plot !== 'function') {
            container.hide();
            fallback.prop('open', true);
            return false;
        }
        var plot;
        try {
            plot = $.plot(container, series, options);
        } catch (error) {
            container.hide();
            fallback.prop('open', true);
            console.error('Dashboard chart rendering failed', error);
            return false;
        }
        var width = element.clientWidth;
        var height = element.clientHeight;
        function redraw() {
            if (!element.clientWidth || !element.clientHeight ||
                (width === element.clientWidth && height === element.clientHeight)) {
                return;
            }
            width = element.clientWidth;
            height = element.clientHeight;
            plot.resize();
            plot.setupGrid();
            plot.draw();
        }
        if (typeof ResizeObserver === 'function') {
            var observer = new ResizeObserver(redraw);
            observer.observe(element);
        } else {
            $(window).on('resize', redraw);
            $(document).on('collapsed.lte.pushmenu shown.lte.pushmenu', function () {
                window.setTimeout(redraw, 350);
            });
        }
        return true;
    };
}());
JS);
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
