<?php
/**
 * @var yii\web\View $this
 * @var array $socioeconomic
 */

use common\assets\Flot;
use yii\helpers\Html;
use yii\helpers\Json;

Flot::register($this);
$formatter = Yii::$app->formatter;
$charts = [
    'education' => [
        'title' => Yii::t('frontend', 'Recorded education'),
        'note' => Yii::t('frontend', 'Education recorded for all living residents, not an adult attainment rate.'),
    ],
    'occupation' => [
        'title' => Yii::t('frontend', 'Occupation distribution'),
        'note' => Yii::t('frontend', 'Ten largest recorded categories; remaining categories and unknown shown separately when present.'),
    ],
    'income' => [
        'title' => Yii::t('frontend', 'Income distribution'),
        'note' => Yii::t('frontend', 'Recorded individual income categories; unknown is distinct from no income.'),
    ],
];
$plots = [];
foreach ($charts as $key => $chart) {
    $rows = $socioeconomic[$key];
    if (array_sum(array_column($rows, 'count')) === 0) {
        continue;
    }
    $ticks = $points = [];
    foreach (array_reverse($rows) as $index => $row) {
        $ticks[] = [$index, $row['label']];
        $points[] = [$row['count'], $index];
    }
    $maximum = max(array_column($rows, 'count'));
    $step = max(1, (int) ceil($maximum / 5));
    $plots[] = [
        'id' => 'dashboard-' . $key . '-chart',
        'ticks' => $ticks, 'points' => $points,
        'step' => $step, 'max' => (int) ceil($maximum / $step) * $step,
    ];
}
$chartData = Json::htmlEncode([
    'plots' => $plots,
    'locale' => str_replace('_', '-', Yii::$app->language),
]);
$this->registerJs(<<<JS
(function () {
    var data = $chartData;
    if (typeof $.plot !== 'function') {
        return;
    }
    var number = new Intl.NumberFormat(data.locale);
    data.plots.forEach(function (chart) {
        var container = $('#' + chart.id);
        if (!container.length || !container.is(':visible')) {
            return;
        }
        var tooltip = container.parent().find('.dashboard-distribution-tooltip');
        // Keep reference labels readable on narrow displays; the full labels
        // remain available in the tooltip and aggregate table.
        var labelWidth = Math.max(80, Math.min(220, Math.floor(container.width() * 0.42)));
        $.plot(container, [{ color: '#17a2b8', data: chart.points }], {
            series: { bars: { show: true, horizontal: true, align: 'center', barWidth: 0.7, lineWidth: 0, fill: 0.9 } },
            xaxis: { min: 0, max: chart.max, tickSize: chart.step, tickDecimals: 0, autoScale: 'none' },
            yaxis: { min: -0.5, max: chart.ticks.length - 0.5, ticks: chart.ticks, labelWidth: labelWidth, autoScale: 'none' },
            grid: { hoverable: true, borderWidth: 0, mouseActiveRadius: 6 },
            legend: { show: false }
        });
        container.on('plothover', function (event, pos, item) {
            tooltip.text(item ? chart.ticks[item.dataIndex][1] + ': ' + number.format(item.datapoint[0]) : '');
        });
        container.on('mouseleave', function () { tooltip.text(''); });
    });
}());
JS);
?>
<section aria-label="<?php echo Html::encode(Yii::t('frontend', 'Socioeconomic distribution')) ?>">
    <div class="row">
        <?php foreach ($charts as $key => $chart): ?>
            <?php $rows = $socioeconomic[$key]; ?>
            <div class="col-12 <?php echo $key === 'income' ? '' : 'col-lg-6' ?>">
                <div class="card">
                    <div class="card-header"><h2 class="card-title"><?php echo Html::encode($chart['title']) ?></h2></div>
                    <div class="card-body">
                        <p class="small text-muted"><?php echo Html::encode($chart['note']) ?></p>
                        <?php if (array_sum(array_column($rows, 'count')) > 0): ?>
                            <div id="dashboard-<?php echo Html::encode($key) ?>-chart" style="height:<?php echo max(180, count($rows) * 36 + 30) ?>px" aria-hidden="true"></div>
                            <p class="dashboard-distribution-tooltip small text-muted mb-1" style="min-height:1.5em"></p>
                            <details>
                                <summary><?php echo Html::encode(Yii::t('frontend', 'View aggregate data')) ?></summary>
                                <dl class="row mb-0">
                                    <?php foreach ($rows as $row): ?>
                                        <dt class="col-9"><?php echo Html::encode($row['label']) ?></dt>
                                        <dd class="col-3"><?php echo Html::encode($formatter->asInteger($row['count'])) ?></dd>
                                    <?php endforeach ?>
                                </dl>
                            </details>
                        <?php else: ?>
                            <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'No data available for this chart.')) ?></p>
                        <?php endif ?>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</section>
