<?php
/**
 * @var yii\web\View $this
 * @var array $populationStructure
 */

use common\assets\Flot;
use yii\helpers\Html;
use yii\helpers\Json;

Flot::register($this);

$formatter = Yii::$app->formatter;
$pyramid = $populationStructure['pyramid'];
$ageGroups = $populationStructure['ageGroups'];
$marital = $populationStructure['marital'];
$maleLabel = Yii::t('common', 'Male');
$femaleLabel = Yii::t('common', 'Female');
$ageLabels = [
    '0–14' => Yii::t('frontend', 'Ages 0–14'),
    '15–64' => Yii::t('frontend', 'Ages 15–64'),
    '65+' => Yii::t('frontend', 'Ages 65+'),
];
$pyramidTicks = $male = $female = [];
$maximum = 1;
foreach ($pyramid as $index => $row) {
    $pyramidTicks[] = [$index, $row['label']];
    $male[] = [-$row['male'], $index];
    $female[] = [$row['female'], $index];
    $maximum = max($maximum, $row['male'], $row['female']);
}
$ageSeries = [];
$ageColors = ['#17a2b8', '#28a745', '#6c757d'];
$offset = 0;
foreach ($ageGroups as $label => $count) {
    $ageSeries[] = [
        'label' => $ageLabels[$label],
        'color' => $ageColors[count($ageSeries)],
        'data' => [[$offset + $count, 0, $offset]],
    ];
    $offset += $count;
}
$maritalTicks = $maritalPoints = [];
foreach (array_reverse($marital) as $index => $row) {
    $maritalTicks[] = [$index, $row['label']];
    $maritalPoints[] = [$row['count'], $index];
}
$maritalTotal = array_sum(array_column($marital, 'count'));
$pyramidTotal = array_sum(array_column($pyramid, 'male')) + array_sum(array_column($pyramid, 'female'));
$unknownAge = $populationStructure['unknownAge'];
$unknownSex = $populationStructure['unknownPyramidSex'];
$chartData = Json::htmlEncode([
    'pyramid' => [
        ['label' => $maleLabel, 'color' => '#007bff', 'data' => $male],
        ['label' => $femaleLabel, 'color' => '#e83e8c', 'data' => $female],
    ],
    'pyramidTicks' => $pyramidTicks,
    'maximum' => $maximum,
    'ages' => $ageSeries,
    'ageTotal' => $offset,
    'marital' => [['color' => '#17a2b8', 'data' => $maritalPoints]],
    'maritalTicks' => $maritalTicks,
    'locale' => str_replace('_', '-', Yii::$app->language),
]);

$this->registerJs(<<<JS
(function () {
    var data = $chartData;
    if (typeof $.plot !== 'function') {
        return;
    }
    var number = new Intl.NumberFormat(data.locale);
    function countLabel(value) {
        return number.format(Math.abs(value));
    }
    function plot(id, series, xaxis, yaxis, labelFor) {
        var container = $(id);
        if (!container.length || !container.is(':visible')) {
            return;
        }
        var tooltip = container.parent().find('.dashboard-chart-tooltip');
        $.plot(container, series, {
            series: { bars: { show: true, horizontal: true, align: 'center', barWidth: 0.7, lineWidth: 0, fill: 0.9 } },
            xaxis: $.extend({ tickDecimals: 0, tickFormatter: countLabel, autoScale: 'none' }, xaxis),
            yaxis: $.extend({ autoScale: 'none' }, yaxis),
            grid: { hoverable: true, borderWidth: 0, mouseActiveRadius: 6 },
            legend: { show: false }
        });
        container.on('plothover', function (event, pos, item) {
            if (!item) {
                tooltip.text('');
                return;
            }
            tooltip.text(labelFor(item));
        });
        container.on('mouseleave', function () { tooltip.text(''); });
    }
    plot('#dashboard-pyramid-chart', data.pyramid,
        { min: -data.maximum, max: data.maximum },
        { min: -0.5, max: data.pyramidTicks.length - 0.5, ticks: data.pyramidTicks },
        function (item) {
            return data.pyramidTicks[item.dataIndex][1] + ' · ' + item.series.label + ': ' + countLabel(item.datapoint[0]);
        });
    plot('#dashboard-age-chart', data.ages,
        { min: 0, max: Math.max(1, data.ageTotal) },
        { min: -0.5, max: 0.5, ticks: [] },
        function (item) {
            return item.series.label + ': ' + countLabel(item.datapoint[0] - item.datapoint[2]);
        });
    plot('#dashboard-marital-chart', data.marital,
        { min: 0, max: Math.max(1, Math.max.apply(null, data.marital[0].data.map(function (point) { return point[0]; }))) },
        { min: -0.5, max: data.maritalTicks.length - 0.5, ticks: data.maritalTicks },
        function (item) {
            return data.maritalTicks[item.dataIndex][1] + ': ' + countLabel(item.datapoint[0]);
        });
}());
JS);
?>
<section aria-label="<?php echo Html::encode(Yii::t('frontend', 'Population structure')) ?>">
    <div class="card">
        <div class="card-header"><h2 class="card-title"><?php echo Html::encode(Yii::t('frontend', 'Population pyramid')) ?></h2></div>
        <div class="card-body">
            <?php if ($pyramidTotal > 0): ?>
                <div class="d-flex justify-content-center mb-2">
                    <span class="text-primary mr-4"><?php echo Html::encode($maleLabel) ?></span>
                    <span style="color:#e83e8c"><?php echo Html::encode($femaleLabel) ?></span>
                </div>
                <div id="dashboard-pyramid-chart" style="height:480px" aria-hidden="true"></div>
                <p class="dashboard-chart-tooltip small text-muted mb-1" style="min-height:1.5em"></p>
                <details>
                    <summary><?php echo Html::encode(Yii::t('frontend', 'View aggregate data')) ?></summary>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th scope="col"><?php echo Html::encode(Yii::t('frontend', 'Age group')) ?></th><th scope="col"><?php echo Html::encode($maleLabel) ?></th><th scope="col"><?php echo Html::encode($femaleLabel) ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($pyramid as $row): ?>
                                <tr><th scope="row"><?php echo Html::encode($row['label']) ?></th><td><?php echo Html::encode($formatter->asInteger($row['male'])) ?></td><td><?php echo Html::encode($formatter->asInteger($row['female'])) ?></td></tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            <?php else: ?>
                <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'No data available for this chart.')) ?></p>
            <?php endif ?>
            <p class="small text-muted mb-0"><?php echo Html::encode(Yii::t('frontend', 'Unknown age: {age}; known age but unknown sex: {sex}.', [
                'age' => $formatter->asInteger($unknownAge), 'sex' => $formatter->asInteger($unknownSex),
            ])) ?></p>
        </div>
    </div>
    <div class="row">
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title"><?php echo Html::encode(Yii::t('frontend', 'Age composition')) ?></h2></div>
                <div class="card-body">
                    <?php if ($offset > 0): ?>
                        <div id="dashboard-age-chart" style="height:110px" aria-hidden="true"></div>
                        <p class="dashboard-chart-tooltip small text-muted mb-1" style="min-height:1.5em"></p>
                        <?php foreach ($ageSeries as $index => $series): ?>
                            <p class="mb-1"><span class="mr-2" style="color:<?php echo Html::encode($series['color']) ?>" aria-hidden="true">■</span><?php echo Html::encode($series['label'] . ': ' . $formatter->asInteger(array_values($ageGroups)[$index])) ?></p>
                        <?php endforeach ?>
                    <?php else: ?>
                        <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'No data available for this chart.')) ?></p>
                    <?php endif ?>
                    <p class="small text-muted mb-0"><?php echo Html::encode(Yii::t('frontend', 'Unknown age: {count}', ['count' => $formatter->asInteger($unknownAge)])) ?></p>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header"><h2 class="card-title"><?php echo Html::encode(Yii::t('frontend', 'Marital status')) ?></h2></div>
                <div class="card-body">
                    <?php if ($maritalTotal > 0): ?>
                        <div id="dashboard-marital-chart" style="height:240px" aria-hidden="true"></div>
                        <p class="dashboard-chart-tooltip small text-muted mb-1" style="min-height:1.5em"></p>
                        <details>
                            <summary><?php echo Html::encode(Yii::t('frontend', 'View aggregate data')) ?></summary>
                            <dl class="row mb-0">
                                <?php foreach ($marital as $row): ?>
                                    <dt class="col-8"><?php echo Html::encode($row['label']) ?></dt><dd class="col-4"><?php echo Html::encode($formatter->asInteger($row['count'])) ?></dd>
                                <?php endforeach ?>
                            </dl>
                        </details>
                    <?php else: ?>
                        <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'No data available for this chart.')) ?></p>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
</section>
