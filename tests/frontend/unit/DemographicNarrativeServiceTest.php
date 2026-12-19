<?php

namespace tests\frontend\unit;

use frontend\services\DemographicNarrativeService;
use PHPUnit\Framework\TestCase;
use Yii;

final class DemographicNarrativeServiceTest extends TestCase
{
    public function testNarrativeRules(): void
    {
        $language = Yii::$app->language;
        $formatter = Yii::$app->formatter;
        $locale = $formatter->locale;
        try {
            Yii::$app->language = 'en-US';
            $formatter->locale = 'en-US';
            $service = new DemographicNarrativeService();
            $summary = ['population' => 10, 'families' => 3, 'averageFamilySize' => 3.0,
                'male' => 6, 'female' => 3, 'unknownSex' => 1];
            $indicators = ['ageGroups' => ['0–14' => 2, '15–64' => 6, '65+' => 1],
                'knownAge' => 9, 'unknownAge' => 1, 'productiveAgeShare' => 100 * 6 / 9,
                'dependencyRatio' => 50.0];
            $result = $service->generate($summary, $indicators);
            self::assertStringContainsString('males outnumber females', $result['text']);
            self::assertStringContainsString('largest group is aged 15–64', $result['text']);
            self::assertStringContainsString('approximately 50.0 residents', $result['text']);
            self::assertSame(['Residents with unspecified sex: 1', 'Unknown age: 1'], $result['notes']);
            self::assertSame($result, $service->generate($summary, $indicators));

            $female = $service->generate(array_replace($summary, ['male' => 3, 'female' => 6]), array_replace($indicators, [
                'ageGroups' => ['0–14' => 6, '15–64' => 2, '65+' => 1],
                'productiveAgeShare' => 100 * 2 / 9, 'dependencyRatio' => 350.0,
            ]));
            self::assertStringContainsString('females outnumber males', $female['text']);
            self::assertStringContainsString('largest recorded age group is Ages 0–14', $female['text']);

            $older = $service->generate($summary, array_replace($indicators, [
                'ageGroups' => ['0–14' => 1, '15–64' => 2, '65+' => 6],
                'productiveAgeShare' => 100 * 2 / 9, 'dependencyRatio' => 350.0,
            ]));
            self::assertStringContainsString('largest recorded age group is Ages 65+', $older['text']);

            $tie = $service->generate(array_replace($summary, ['male' => 4, 'female' => 4, 'unknownSex' => 2]), array_replace($indicators, [
                'ageGroups' => ['0–14' => 4, '15–64' => 4, '65+' => 1],
                'productiveAgeShare' => 100 * 4 / 9, 'dependencyRatio' => 125.0,
            ]));
            self::assertStringContainsString('male and female counts are equal', $tie['text']);
            self::assertStringContainsString('Multiple age groups share the highest recorded count', $tie['text']);

            $unknown = $service->generate(array_replace($summary, ['male' => 0, 'female' => 0, 'unknownSex' => 10]), array_replace($indicators, [
                'ageGroups' => ['0–14' => 0, '15–64' => 0, '65+' => 0],
                'knownAge' => 0, 'unknownAge' => 10, 'productiveAgeShare' => null, 'dependencyRatio' => null,
            ]));
            self::assertStringContainsString('Sex composition data is unavailable.', $unknown['text']);
            self::assertStringContainsString('Age indicators are unavailable', $unknown['text']);
            self::assertStringNotContainsString('For every 100', $unknown['text']);
        } finally {
            Yii::$app->language = $language;
            $formatter->locale = $locale;
        }
    }
}
