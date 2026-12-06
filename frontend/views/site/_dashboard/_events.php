<?php
/**
 * @var yii\web\View $this
 * @var array $eventTrends
 */

use common\assets\Flot;
use yii\helpers\Html;
use yii\helpers\Json;

Flot::register($this);
$formatter = Yii::$app->formatter;
$labels = [
    'marriages' => Yii::t('frontend', 'Marriages'),
    'divorces' => Yii::t('frontend', 'Divorces'),
    'deaths' => Yii::t('frontend', 'Deaths'),
];
$colors = ['marriages' => '#28a745', 'divorces' => '#fd7e14', 'deaths' => '#6c757d'];
$charts = [
    'marriage-trend' => [
        'title' => Yii::t('frontend', 'Marriage and divorce trend'),
        'keys' => ['marriages', 'divorces'],
    ],
    'mortality-trend' => [
        'title' => Yii::t('frontend', 'Mortality trend'),
        'keys' => ['deaths'],
    ],
];
$lastYear = $eventTrends[count($eventTrends) - 1]['year'];
$ticks = [];
foreach ($eventTrends as $row) {
    $ticks[] = [$row['year'], (string) $row['year'] . ($row['year'] === $lastYear ? '*' : '')];
}
$plots = [];
foreach ($charts as $id => $chart) {
    $series = [];
    $maximum = 0;
    foreach ($chart['keys'] as $key) {
        $points = [];
        foreach ($eventTrends as $row) {
            $points[] = [$row['year'], $row[$key]];
            $maximum = max($maximum, $row[$key]);
        }
        $series[] = ['label' => $labels[$key], 'color' => $colors[$key], 'data' => $points];
    }
    $step = max(1, (int) ceil($maximum / 5));
    $upper = max($step, (int) ceil($maximum / $step) * $step);
    $plots[] = ['id' => 'dashboard-' . $id . '-chart', 'series' => $series, 'max' => $upper, 'step' => $step];
}
$chartData = Json::htmlEncode([
    'plots' => $plots,
    'ticks' => $ticks,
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
        var tooltip = container.parent().find('.dashboard-event-tooltip');
        $.plot(container, chart.series, {
            series: { lines: { show: true, lineWidth: 2 }, points: { show: true, radius: 3 } },
            xaxis: { min: data.ticks[0][0] - 0.1, max: data.ticks[data.ticks.length - 1][0] + 0.1,
                ticks: data.ticks, autoScale: 'none', tickDecimals: 0 },
            yaxis: { min: 0, max: chart.max, tickSize: chart.step, tickDecimals: 0, autoScale: 'none' },
            grid: { hoverable: true, borderWidth: 0, mouseActiveRadius: 8 },
            legend: { show: false }
        });
        container.on('plothover', function (event, pos, item) {
            tooltip.text(item ? item.datapoint[0] + ': ' + chart.series.map(function (series) {
                return series.label + ' ' + number.format(series.data[item.dataIndex][1]);
            }).join(' · ') : '');
        });
        container.on('mouseleave', function () { tooltip.text(''); });
    });
}());
JS);
?>
<section aria-label="<?php echo Html::encode(Yii::t('frontend', 'Demographic events')) ?>">
    <div class="row">
        <?php foreach ($charts as $id => $chart): ?>
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header"><h2 class="card-title"><?php echo Html::encode($chart['title']) ?></h2></div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-center mb-2">
                            <?php foreach ($chart['keys'] as $key): ?>
                                <span class="mr-3"><span style="color:<?php echo Html::encode($colors[$key]) ?>" aria-hidden="true">●</span> <?php echo Html::encode($labels[$key]) ?></span>
                            <?php endforeach ?>
                        </div>
                        <div id="dashboard-<?php echo Html::encode($id) ?>-chart" style="height:260px" aria-hidden="true"></div>
                        <p class="dashboard-event-tooltip small text-muted mb-1" style="min-height:1.5em"></p>
                        <p class="small text-muted"><?php echo Html::encode(Yii::t('frontend', '* {year}: current year, data through the dashboard date.', ['year' => $lastYear])) ?></p>
                        <details>
                            <summary><?php echo Html::encode(Yii::t('frontend', 'View aggregate data')) ?></summary>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead><tr>
                                        <th scope="col"><?php echo Html::encode(Yii::t('frontend', 'Year')) ?></th>
                                        <?php foreach ($chart['keys'] as $key): ?>
                                            <th scope="col"><?php echo Html::encode($labels[$key]) ?></th>
                                        <?php endforeach ?>
                                    </tr></thead>
                                    <tbody>
                                    <?php foreach ($eventTrends as $row): ?>
                                        <tr>
                                            <th scope="row"><?php echo Html::encode((string) $row['year'] . ($row['year'] === $lastYear ? '*' : '')) ?></th>
                                            <?php foreach ($chart['keys'] as $key): ?>
                                                <td><?php echo Html::encode($formatter->asInteger($row[$key])) ?></td>
                                            <?php endforeach ?>
                                        </tr>
                                    <?php endforeach ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</section>
