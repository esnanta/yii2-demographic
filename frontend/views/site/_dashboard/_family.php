<?php
/**
 * @var yii\web\View $this
 * @var array $familyComposition
 */

echo $this->render('_bars', [
    'sectionLabel' => Yii::t('frontend', 'Family composition'),
    'distributions' => ['family-size' => $familyComposition['distribution']],
    'charts' => [
        'family-size' => [
            'title' => Yii::t('frontend', 'Family size distribution'),
            'horizontal' => false,
            'fullWidth' => true,
            'note' => Yii::t('frontend', 'Number of families by current living members. A size of zero means no qualifying members; 7+ includes all larger families.'),
            'total' => Yii::t('frontend', 'Families: {families}; current living memberships: {members}', [
                'families' => Yii::$app->formatter->asInteger($familyComposition['familyCount']),
                'members' => Yii::$app->formatter->asInteger($familyComposition['memberCount']),
            ]),
        ],
    ],
]);
