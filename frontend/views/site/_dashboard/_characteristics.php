<?php
/**
 * @var yii\web\View $this
 * @var array $characteristics
 */

echo $this->render('_bars', [
    'sectionLabel' => Yii::t('frontend', 'Resident characteristics'),
    'distributions' => $characteristics,
    'charts' => [
        'religion' => [
            'title' => Yii::t('frontend', 'Religion distribution'),
        ],
        'nationality' => [
            'title' => Yii::t('frontend', 'Nationality distribution'),
        ],
        'blood' => [
            'title' => Yii::t('frontend', 'Blood type distribution'),
            'horizontal' => false,
            'fullWidth' => true,
        ],
        'disability' => [
            'title' => Yii::t('frontend', 'Recorded disability types'),
            'fullWidth' => true,
            'total' => Yii::t('frontend', 'Residents with recorded disabilities: {count}', [
                'count' => Yii::$app->formatter->asInteger($characteristics['disabilityTotal']),
            ]),
            'note' => Yii::t('frontend', 'A resident may have multiple disability types. Category counts may overlap.'),
        ],
    ],
]);
