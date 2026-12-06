<?php
/**
 * @var yii\web\View $this
 * @var array $summary
 */

use yii\helpers\Html;

$formatter = Yii::$app->formatter;
$cards = [
    'population' => [Yii::t('frontend', 'Living population'), 'fas fa-users', 'info'],
    'families' => [Yii::t('frontend', 'Families'), 'fas fa-home', 'info'],
    'male' => [Yii::t('common', 'Male'), 'fas fa-male', 'primary'],
    'female' => [Yii::t('common', 'Female'), 'fas fa-female', 'primary'],
    'marriages' => [Yii::t('frontend', 'Marriages in {year}', ['year' => $summary['year']]), 'fas fa-heart', 'success'],
    'divorces' => [Yii::t('frontend', 'Divorces in {year}', ['year' => $summary['year']]), 'fas fa-calendar', 'secondary'],
    'deaths' => [Yii::t('frontend', 'Deaths in {year}', ['year' => $summary['year']]), 'fas fa-calendar', 'secondary'],
    'averageFamilySize' => [Yii::t('frontend', 'Average family size'), 'fas fa-user-friends', 'info'],
];
?>
<section aria-label="<?php echo Html::encode(Yii::t('frontend', 'Population summary')) ?>">
    <div class="row">
        <?php foreach ($cards as $key => [$label, $icon, $color]): ?>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="info-box" id="dashboard-<?php echo Html::encode($key) ?>">
                    <span class="info-box-icon bg-<?php echo Html::encode($color) ?>">
                        <i class="<?php echo Html::encode($icon) ?>" aria-hidden="true"></i>
                    </span>
                    <div class="info-box-content">
                        <span class="info-box-text text-wrap"><?php echo Html::encode($label) ?></span>
                        <span class="info-box-number"><?php echo Html::encode(
                            $summary[$key] === null
                                ? Yii::t('frontend', 'Not applicable')
                                : ($key === 'averageFamilySize'
                                    ? $formatter->asDecimal($summary[$key], 1)
                                    : $formatter->asInteger($summary[$key]))
                        ) ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <?php if ($summary['unknownSex'] > 0): ?>
        <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'Residents with unspecified sex: {count}', [
            'count' => $formatter->asInteger($summary['unknownSex']),
        ])) ?></p>
    <?php endif ?>
    <?php if ($summary['population'] === 0 && $summary['families'] === 0): ?>
        <p class="text-muted"><?php echo Html::encode(Yii::t('frontend', 'No current population or family data available.')) ?></p>
    <?php endif ?>
</section>
