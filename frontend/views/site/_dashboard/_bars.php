<?php
/**
 * @var yii\web\View $this
 * @var string $sectionLabel
 * @var array $charts
 * @var array $distributions
 */

use yii\helpers\Html;
use yii\helpers\Json;

$formatter = Yii::$app->formatter;
$plots = [];
foreach ($charts as $key => $chart) {
    $rows = $distributions[$key];
    if (array_sum(array_column($rows, 'count')) === 0) {
        continue;
    }
    $ticks = $points = [];
    $horizontal = $chart['horizontal'] ?? true;
    foreach ($horizontal ? array_reverse($rows) : $rows as $index => $row) {
        $ticks[] = [$index, $row['label']];
        $points[] = $horizontal ? [$row['count'], $index] : [$index, $row['count']];
    }
    $maximum = max(array_column($rows, 'count'));
    $step = max(1, (int) ceil($maximum / 5));
    $plots[] = [
        'id' => 'dashboard-' . $key . '-chart',
        'ticks' => array_map(static fn (array $tick): array => [$tick[0], Html::encode($tick[1])], $ticks),
        'labels' => array_column($ticks, 1), 'points' => $points, 'horizontal' => $horizontal,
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
        var countAxis = { min: 0, max: chart.max, tickSize: chart.step, tickDecimals: 0, autoScale: 'none' };
        var categoryAxis = { min: -0.5, max: chart.ticks.length - 0.5, ticks: chart.ticks, autoScale: 'none' };
        if (chart.horizontal) {
            categoryAxis.labelWidth = labelWidth;
        }
        if (!window.demographicDashboardPlot(container, [{ color: '#17a2b8', data: chart.points }], {
            series: { bars: { show: true, horizontal: chart.horizontal, align: 'center', barWidth: 0.7, lineWidth: 0, fill: 0.9 } },
            xaxis: chart.horizontal ? countAxis : categoryAxis,
            yaxis: chart.horizontal ? categoryAxis : countAxis,
            grid: { hoverable: true, borderWidth: 0, mouseActiveRadius: 6 },
            legend: { show: false }
        })) {
            return;
        }
        container.on('plothover', function (event, pos, item) {
            tooltip.text(item ? chart.labels[item.dataIndex] + ': ' + number.format(item.datapoint[chart.horizontal ? 0 : 1]) : '');
        });
        container.on('mouseleave', function () { tooltip.text(''); });
    });
}());
JS);
?>
<section aria-label="<?php echo Html::encode($sectionLabel) ?>">
    <div class="row">
        <?php foreach ($charts as $key => $chart): ?>
            <?php $rows = $distributions[$key]; ?>
            <div class="col-12 <?php echo !empty($chart['fullWidth']) ? '' : 'col-lg-6' ?>">
                <div class="card">
                    <div class="card-header"><h2 class="card-title"><?php echo Html::encode($chart['title']) ?></h2></div>
                    <div class="card-body">
                        <?php if (!empty($chart['note'])): ?>
                            <p class="small text-muted"><?php echo Html::encode($chart['note']) ?></p>
                        <?php endif ?>
                        <?php if (isset($chart['total'])): ?>
                            <p class="font-weight-bold"><?php echo Html::encode($chart['total']) ?></p>
                        <?php endif ?>
                        <?php if (array_sum(array_column($rows, 'count')) > 0): ?>
                            <div class="overflow-auto">
                                <div id="dashboard-<?php echo Html::encode($key) ?>-chart" style="height:<?php echo ($chart['horizontal'] ?? true) ? max(180, count($rows) * 36 + 30) : 280 ?>px;<?php echo ($chart['horizontal'] ?? true) ? '' : 'min-width:560px' ?>" aria-hidden="true"></div>
                                <p class="dashboard-distribution-tooltip small text-muted mb-1" style="min-height:1.5em"></p>
                            </div>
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
