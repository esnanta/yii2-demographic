<?php
/**
 * @var yii\web\View $this
 * @var array $summary
 * @var array $indicators
 */

use yii\helpers\Html;

$formatter = Yii::$app->formatter;
$sentences = [];
if ($summary['population'] === 0 && $summary['families'] === 0) {
    $sentences[] = Yii::t('frontend', 'No current population or family data available.');
} else {
    $parameters = [
        'population' => $formatter->asInteger($summary['population']),
        'families' => $formatter->asInteger($summary['families']),
    ];
    if ($summary['averageFamilySize'] !== null) {
        $parameters['average'] = $formatter->asDecimal($summary['averageFamilySize'], 1);
        $sentences[] = Yii::t('frontend', 'The village has {population} living residents and {families} registered families, with an average of {average} current living members per family.', $parameters);
    } else {
        $sentences[] = Yii::t('frontend', 'The village has {population} living residents and {families} registered families.', $parameters);
    }

    if ($indicators['productiveAgeShare'] !== null) {
        $sentences[] = Yii::t('frontend', 'Of residents with known ages, {share} are aged 15–64.', [
            'share' => $formatter->asPercent($indicators['productiveAgeShare'] / 100, 1),
        ]);
        if ($indicators['dependencyRatio'] !== null) {
            $sentences[] = Yii::t('frontend', 'For every 100 residents aged 15–64, there are approximately {ratio} residents aged 0–14 or 65+.', [
                'ratio' => $formatter->asDecimal($indicators['dependencyRatio'], 1),
            ]);
        } else {
            $sentences[] = Yii::t('frontend', 'The dependency ratio is unavailable because no residents are recorded in the 15–64 age group.');
        }
    } elseif ($summary['population'] > 0) {
        $sentences[] = Yii::t('frontend', 'Age indicators are unavailable because no resident ages are known.');
    }
}
?>
<section class="card" id="dashboard-narrative" aria-labelledby="dashboard-narrative-heading">
    <div class="card-header">
        <h2 class="card-title" id="dashboard-narrative-heading"><?php echo Html::encode(Yii::t('frontend', 'Demographic overview')) ?></h2>
    </div>
    <div class="card-body">
        <p class="mb-0"><?php echo Html::encode(implode(' ', $sentences)) ?></p>
        <?php if ($indicators['unknownAge'] > 0): ?>
            <p class="small text-muted mb-0 mt-2"><?php echo Html::encode(Yii::t('frontend', 'Unknown age: {count}', [
                'count' => $formatter->asInteger($indicators['unknownAge']),
            ])) ?></p>
        <?php endif ?>
    </div>
</section>
