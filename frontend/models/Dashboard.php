<?php

namespace frontend\models;

use common\helpers\BloodTypeHelper;
use common\helpers\MaritalStatusHelper;
use common\helpers\SexCodeHelper;
use common\models\Deceased;
use common\models\Disability;
use common\models\Education;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Income;
use common\models\Marriage;
use common\models\Nationality;
use common\models\Occupation;
use common\models\Religion;
use common\models\Resident;
use common\models\ResidentDisability;
use DateTimeImmutable;
use Yii;
use yii\base\Model;
use yii\db\Expression;
use yii\db\Query;

/**
 * Read-only aggregate statistics for the public village dashboard.
 */
class Dashboard extends Model
{
    public function summary(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');
        return $this->buildSummary($asOf, $this->eventTrends($asOf), $this->familyComposition($asOf));
    }

    public function dashboardData(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');
        $events = $this->eventTrends($asOf);
        $families = $this->familyComposition($asOf);

        return [
            'summary' => $this->buildSummary($asOf, $events, $families),
            'populationStructure' => $this->populationStructure($asOf),
            'eventTrends' => $events,
            'socioeconomic' => $this->socioeconomicDistribution(),
            'characteristics' => $this->residentCharacteristics(),
            'familyComposition' => $families,
        ];
    }

    public function overviewData(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');
        $events = $this->eventTrends($asOf);

        $summary = $this->buildSummary($asOf, $events, $this->familyComposition($asOf));

        return [
            'summary' => $summary,
            'indicators' => $this->demographicIndicators($asOf, $summary),
            'eventTrends' => $events,
        ];
    }

    public function populationData(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');

        return [
            'asOf' => $asOf->format('Y-m-d'),
            'populationStructure' => $this->populationStructure($asOf),
            'familyComposition' => $this->familyComposition($asOf),
        ];
    }

    public function socioeconomicData(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');

        return [
            'asOf' => $asOf->format('Y-m-d'),
            'socioeconomic' => $this->socioeconomicDistribution(),
            'characteristics' => $this->residentCharacteristics(),
        ];
    }

    private function buildSummary(DateTimeImmutable $asOf, array $events, array $families): array
    {
        $date = $asOf->format('Y-m-d');
        $currentEvents = $events[count($events) - 1];

        $population = 0;
        $male = 0;
        $female = 0;
        $groups = Resident::find()->alive()
            ->select(['sex_code', 'total' => new Expression('COUNT(*)')])
            ->groupBy('sex_code')->asArray()->all();
        foreach ($groups as $group) {
            $count = (int) $group['total'];
            $population += $count;
            if ((int) $group['sex_code'] === SexCodeHelper::MALE) {
                $male += $count;
            } elseif ((int) $group['sex_code'] === SexCodeHelper::FEMALE) {
                $female += $count;
            }
        }

        return [
            'population' => $population,
            'families' => $families['familyCount'],
            'male' => $male,
            'female' => $female,
            'unknownSex' => $population - $male - $female,
            'marriages' => $currentEvents['marriages'],
            'divorces' => $currentEvents['divorces'],
            'deaths' => $currentEvents['deaths'],
            'averageFamilySize' => $families['averageFamilySize'],
            'asOf' => $date,
            'year' => (int) $asOf->format('Y'),
        ];
    }

    /**
     * Overview indicators derived from living-resident aggregates.
     * Age shares exclude unknown ages; ratios are expressed per 100.
     */
    private function demographicIndicators(DateTimeImmutable $asOf, array $summary): array
    {
        $groups = ['0–14' => 0, '15–64' => 0, '65+' => 0];
        $unknownAge = 0;
        foreach ($this->ageSexCounts($asOf->format('Y-m-d')) as $row) {
            $count = (int) $row['total'];
            if ($row['age'] === null || (int) $row['age'] < 0) {
                $unknownAge += $count;
                continue;
            }
            $age = (int) $row['age'];
            $groups[$age < 15 ? '0–14' : ($age < 65 ? '15–64' : '65+')] += $count;
        }

        $children = $groups['0–14'];
        $productive = $groups['15–64'];
        $older = $groups['65+'];
        $knownAge = array_sum($groups);
        $ratio = static fn (int $numerator, int $denominator): ?float =>
            $denominator > 0 ? 100.0 * $numerator / $denominator : null;

        return [
            'ageGroups' => $groups,
            'knownAge' => $knownAge,
            'unknownAge' => $unknownAge,
            'sexRatio' => $ratio($summary['male'], $summary['female']),
            'productiveAgeShare' => $ratio($productive, $knownAge),
            'dependencyRatio' => $ratio($children + $older, $productive),
            'childShare' => $ratio($children, $knownAge),
            'olderShare' => $ratio($older, $knownAge),
            'agingIndex' => $ratio($older, $children),
        ];
    }

    private function ageSexCounts(string $date): array
    {
        // Group by computed age and sex, not individual birth dates or records.
        $ageExpression = new Expression(
            "CASE WHEN [[birth_date]] >= '1000-01-01' AND [[birth_date]] <= :asOf
                THEN TIMESTAMPDIFF(YEAR, [[birth_date]], :ageDate) ELSE NULL END",
            [':asOf' => $date, ':ageDate' => $date]
        );
        return Resident::find()->alive()
            ->select(['age' => $ageExpression, 'sex_code', 'total' => new Expression('COUNT(*)')])
            ->groupBy(['age', 'sex_code'])->asArray()->all();
    }

    public function populationStructure(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');
        $date = $asOf->format('Y-m-d');
        $pyramid = [];
        for ($age = 0; $age <= 75; $age += 5) {
            $pyramid[$age] = [
                'label' => $age === 75 ? '75+' : $age . '–' . ($age + 4),
                'male' => 0, 'female' => 0,
            ];
        }
        $ageGroups = ['0–14' => 0, '15–64' => 0, '65+' => 0];
        $unknownAge = 0;
        $unknownPyramidSex = 0;

        $rows = $this->ageSexCounts($date);
        foreach ($rows as $row) {
            $count = (int) $row['total'];
            if ($row['age'] === null || (int) $row['age'] < 0) {
                $unknownAge += $count;
                continue;
            }
            $age = (int) $row['age'];
            $ageGroups[$age < 15 ? '0–14' : ($age < 65 ? '15–64' : '65+')] += $count;
            $bucket = min(75, intdiv($age, 5) * 5);
            switch ((int) $row['sex_code']) {
                case SexCodeHelper::MALE:
                    $pyramid[$bucket]['male'] += $count;
                    break;
                case SexCodeHelper::FEMALE:
                    $pyramid[$bucket]['female'] += $count;
                    break;
                default:
                    $unknownPyramidSex += $count;
            }
        }

        $statuses = MaritalStatusHelper::getList();
        $marital = [];
        foreach ($statuses as $code => $label) {
            $marital[$code] = ['label' => $label, 'count' => 0];
        }
        $unknownMarital = 0;
        $rows = Resident::find()->alive()
            ->select(['marital_status', 'total' => new Expression('COUNT(*)')])
            ->groupBy('marital_status')->asArray()->all();
        foreach ($rows as $row) {
            $code = (int) $row['marital_status'];
            $count = (int) $row['total'];
            if (isset($marital[$code])) {
                $marital[$code]['count'] += $count;
            } else {
                $unknownMarital += $count;
            }
        }
        $marital[] = ['label' => Yii::t('frontend', 'Unknown'), 'count' => $unknownMarital];

        return [
            'pyramid' => array_values($pyramid),
            'ageGroups' => $ageGroups,
            'unknownAge' => $unknownAge,
            'unknownPyramidSex' => $unknownPyramidSex,
            'marital' => array_values($marital),
        ];
    }

    /**
     * Five calendar years of recorded events, including the current partial year.
     */
    public function eventTrends(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');
        $date = $asOf->format('Y-m-d');
        $year = (int) $asOf->format('Y');
        $start = sprintf('%04d-01-01', $year - 4);
        $years = [];
        for ($bucket = $year - 4; $bucket <= $year; $bucket++) {
            $years[$bucket] = ['year' => $bucket, 'marriages' => 0, 'divorces' => 0, 'deaths' => 0];
        }

        $events = [
            'marriages' => [Marriage::find()->confirmed($date)->andWhere(['>=', 'marriage_date', $start]), 'marriage_date'],
            'divorces' => [Marriage::find()->divorced($date)->andWhere(['>=', 'divorce_date', $start]), 'divorce_date'],
            'deaths' => [Deceased::find()->byDeathPeriod($start, $date), 'death_date'],
        ];
        foreach ($events as $key => [$query, $column]) {
            $rows = $query->select([
                'event_year' => new Expression('YEAR([[' . $column . ']])'),
                'total' => new Expression('COUNT(*)'),
            ])->groupBy('event_year')->asArray()->all();
            foreach ($rows as $row) {
                $years[(int) $row['event_year']][$key] = (int) $row['total'];
            }
        }

        return array_values($years);
    }

    public function socioeconomicDistribution(): array
    {
        // Education has no explicit rank column; reference insertion order is
        // the educational sequence in the seed catalogue.
        $education = Education::find()->select(['title', 'id'])
            ->orderBy(['id' => SORT_ASC])->indexBy('id')->column();
        $occupations = Occupation::referenceOptions();
        $income = Income::referenceOptions();

        $occupationRows = $this->referenceDistribution('occupation_id', $occupations);
        $unknown = array_pop($occupationRows);
        $occupationRows = array_values(array_filter($occupationRows, static fn (array $row): bool => $row['count'] > 0));
        // Stable tie order follows the reference catalogue (title, then id).
        usort($occupationRows, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
        $top = array_slice($occupationRows, 0, 10);
        $other = array_sum(array_column(array_slice($occupationRows, 10), 'count'));
        if ($other > 0) {
            $top[] = ['label' => Yii::t('frontend', 'Other occupations (remaining categories)'), 'count' => $other];
        }
        if ($unknown['count'] > 0) {
            $top[] = $unknown;
        }

        return [
            'education' => $this->referenceDistribution('education_id', $education),
            'occupation' => $top,
            'income' => $this->referenceDistribution('income_id', $income),
        ];
    }

    /**
     * Count living residents by an approved reference column, retaining the
     * catalogue order and accounting for missing or inactive references.
     */
    private function referenceDistribution(string $column, array $options): array
    {
        $counts = array_fill_keys(array_keys($options), 0);
        $unknown = 0;
        $groups = Resident::find()->alive()
            ->select([$column, 'total' => new Expression('COUNT(*)')])
            ->groupBy($column)->asArray()->all();
        foreach ($groups as $group) {
            $id = $group[$column];
            $count = (int) $group['total'];
            if ($id !== null && isset($counts[$id])) {
                $counts[$id] += $count;
            } else {
                $unknown += $count;
            }
        }
        $rows = [];
        foreach ($options as $id => $label) {
            $rows[] = ['label' => $label, 'count' => $counts[$id]];
        }
        $rows[] = ['label' => Yii::t('frontend', 'Unknown'), 'count' => $unknown];
        return $rows;
    }

    public function residentCharacteristics(): array
    {
        $bloodOptions = BloodTypeHelper::getList();
        unset($bloodOptions[BloodTypeHelper::UNKNOWN]);

        $disabilities = Disability::referenceOptions();
        $links = ResidentDisability::find()
            ->andWhere(['in', 'resident_id', Resident::find()->alive()->select('id')])
            ->andWhere(['in', 'disability_id', Disability::find()->select('id')]);
        $counts = (clone $links)->select([
            'disability_id', 'total' => new Expression('COUNT(DISTINCT [[resident_id]])'),
        ])->groupBy('disability_id')->indexBy('disability_id')->asArray()->all();
        $disabilityRows = [];
        foreach ($disabilities as $id => $label) {
            $disabilityRows[] = ['label' => $label, 'count' => (int) ($counts[$id]['total'] ?? 0)];
        }

        return [
            'religion' => $this->referenceDistribution('religion_id', Religion::referenceOptions()),
            // Explicit unknown, null and unrecognized blood codes share one bucket.
            'blood' => $this->referenceDistribution('blood_type', $bloodOptions),
            'nationality' => $this->referenceDistribution('nationality_id', Nationality::referenceOptions()),
            'disability' => $disabilityRows,
            'disabilityTotal' => (int) $links->count('DISTINCT [[resident_id]]'),
        ];
    }

    /**
     * Distinct current memberships of living residents in active families.
     */
    private function currentFamilyMembers(string $date): \yii\db\ActiveQuery
    {
        return FamilyMember::find()->current($date)
            ->select(['family_id', 'resident_id'])->distinct()
            ->andWhere(['in', 'family_id', Family::find()->select('id')])
            ->andWhere(['in', 'resident_id', Resident::find()->alive()->select('id')]);
    }

    public function familyComposition(?DateTimeImmutable $asOf = null): array
    {
        $asOf ??= new DateTimeImmutable('today');
        $members = $this->currentFamilyMembers($asOf->format('Y-m-d'));

        // Count each family's actual size, including administrative families
        // without any qualifying members. Only size-frequency aggregates leave SQL.
        $sizes = (new Query())->from(['families' => Family::find()->select('id')])
            ->leftJoin(['members' => $members], '[[members.family_id]] = [[families.id]]')
            ->select(['member_count' => new Expression('COUNT([[members.resident_id]])')])
            ->groupBy('families.id');
        $frequencies = (new Query())->from(['sizes' => $sizes])
            ->select(['member_count', 'total' => new Expression('COUNT(*)')])
            ->groupBy('member_count')->all(Family::getDb());

        $buckets = array_fill(0, 8, 0);
        $familyCount = 0;
        $memberCount = 0;
        foreach ($frequencies as $row) {
            $size = (int) $row['member_count'];
            $count = (int) $row['total'];
            $buckets[min(7, $size)] += $count;
            $familyCount += $count;
            $memberCount += $size * $count;
        }
        $distribution = [];
        foreach ($buckets as $size => $count) {
            if ($size === 0 && $count === 0) {
                continue;
            }
            $distribution[] = [
                'label' => $size === 7 ? '7+' : (string) $size,
                'count' => $count,
            ];
        }

        return [
            'distribution' => $distribution,
            'familyCount' => $familyCount,
            'memberCount' => $memberCount,
            'averageFamilySize' => $familyCount > 0 ? (float) ($memberCount / $familyCount) : null,
        ];
    }
}
