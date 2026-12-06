<?php
/**
 * @var yii\web\View $this
 * @var array $socioeconomic
 */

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

$charts['income']['fullWidth'] = true;
echo $this->render('_bars', [
    'sectionLabel' => Yii::t('frontend', 'Socioeconomic distribution'),
    'charts' => $charts,
    'distributions' => $socioeconomic,
]);
