<?php

namespace frontend\services;

use Yii;

/**
 * Produces deterministic, localized descriptions from dashboard aggregates.
 * Does not query the database or infer socioeconomic conditions.
 */
final class DemographicNarrativeService
{
    public function generate(array $summary, array $indicators): array
    {
        $formatter = Yii::$app->formatter;
        $sentences = [];
        $notes = [];

        if ($summary['population'] === 0 && $summary['families'] === 0) {
            $sentences[] = Yii::t('frontend', 'No current population or family data available.');
        } else {
            $sentences[] = $this->describePopulation($summary);
            if ($summary['population'] > 0) {
                $sentences[] = $this->describeSexComposition($summary);
                $sentences[] = $this->describeAgeStructure($indicators);
                if ($indicators['productiveAgeShare'] !== null) {
                    $sentences[] = $this->describeDependencyRatio($indicators);
                }
            }
        }
        if ($summary['unknownSex'] > 0) {
            $notes[] = Yii::t('frontend', 'Residents with unspecified sex: {count}', [
                'count' => $formatter->asInteger($summary['unknownSex']),
            ]);
        }
        if ($indicators['unknownAge'] > 0) {
            $notes[] = Yii::t('frontend', 'Unknown age: {count}', [
                'count' => $formatter->asInteger($indicators['unknownAge']),
            ]);
        }

        return ['text' => implode(' ', $sentences), 'notes' => $notes];
    }

    private function describePopulation(array $summary): string
    {
        $formatter = Yii::$app->formatter;
        $parameters = [
            'population' => $formatter->asInteger($summary['population']),
            'families' => $formatter->asInteger($summary['families']),
        ];
        if ($summary['averageFamilySize'] !== null) {
            $parameters['average'] = $formatter->asDecimal($summary['averageFamilySize'], 1);
            return Yii::t('frontend', 'The village has {population} living residents and {families} registered families, with an average of {average} current living members per family.', $parameters);
        }
        return Yii::t('frontend', 'The village has {population} living residents and {families} registered families.', $parameters);
    }

    private function describeSexComposition(array $summary): string
    {
        if ($summary['male'] > $summary['female']) {
            return Yii::t('frontend', 'Among residents with recorded sex, males outnumber females.');
        }
        if ($summary['female'] > $summary['male']) {
            return Yii::t('frontend', 'Among residents with recorded sex, females outnumber males.');
        }
        if ($summary['male'] > 0) {
            return Yii::t('frontend', 'Among residents with recorded sex, male and female counts are equal.');
        }
        return Yii::t('frontend', 'Sex composition data is unavailable.');
    }

    private function describeAgeStructure(array $indicators): string
    {
        if ($indicators['productiveAgeShare'] === null) {
            return Yii::t('frontend', 'Age indicators are unavailable because no resident ages are known.');
        }
        $groups = $indicators['ageGroups'];
        $maximum = max($groups);
        $largest = array_keys($groups, $maximum, true);
        $share = Yii::$app->formatter->asPercent($indicators['productiveAgeShare'] / 100, 1);
        $productive = Yii::t('frontend', 'Of residents with known ages, {share} are aged 15–64.', ['share' => $share]);
        if (count($largest) > 1) {
            return $productive . ' ' . Yii::t('frontend', 'Multiple age groups share the highest recorded count.');
        }
        $label = match ($largest[0]) {
            '0–14' => Yii::t('frontend', 'Ages 0–14'),
            '15–64' => Yii::t('frontend', 'Ages 15–64'),
            '65+' => Yii::t('frontend', 'Ages 65+'),
        };
        if ($largest[0] === '15–64') {
            return Yii::t('frontend', 'Among residents with known ages, the largest group is aged 15–64 ({share}).', ['share' => $share]);
        }
        return $productive . ' ' . Yii::t('frontend', 'The largest recorded age group is {group} ({share}).', [
            'group' => $label,
            'share' => Yii::$app->formatter->asPercent($maximum / $indicators['knownAge'], 1),
        ]);
    }

    private function describeDependencyRatio(array $indicators): string
    {
        if ($indicators['dependencyRatio'] === null) {
            return Yii::t('frontend', 'The dependency ratio is unavailable because no residents are recorded in the 15–64 age group.');
        }
        return Yii::t('frontend', 'For every 100 residents aged 15–64, there are approximately {ratio} residents aged 0–14 or 65+.', [
            'ratio' => Yii::$app->formatter->asDecimal($indicators['dependencyRatio'], 1),
        ]);
    }
}
