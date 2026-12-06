<?php

namespace frontend\models;

use common\helpers\MaritalStatusHelper;
use common\helpers\SexCodeHelper;
use common\models\Deceased;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Marriage;
use common\models\Resident;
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
        $date = $asOf->format('Y-m-d');
        $yearStart = $asOf->format('Y-01-01');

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

        $families = (int) Family::find()->count();
        $members = FamilyMember::find()->current($date)
            ->select(['family_id', 'resident_id'])->distinct()
            ->andWhere(['in', 'family_id', Family::find()->select('id')])
            ->andWhere(['in', 'resident_id', Resident::find()->alive()->select('id')]);
        $memberCount = (int) (new Query())->from(['members' => $members])->count('*', FamilyMember::getDb());

        return [
            'population' => $population,
            'families' => $families,
            'male' => $male,
            'female' => $female,
            'unknownSex' => $population - $male - $female,
            'marriages' => (int) Marriage::find()->confirmed($date)
                ->andWhere(['>=', 'marriage_date', $yearStart])->count(),
            'divorces' => (int) Marriage::find()->divorced($date)
                ->andWhere(['>=', 'divorce_date', $yearStart])->count(),
            'deaths' => (int) Deceased::find()->byDeathPeriod($yearStart, $date)->count(),
            'averageFamilySize' => $families > 0 ? (float) ($memberCount / $families) : null,
            'asOf' => $date,
            'year' => (int) $asOf->format('Y'),
        ];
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

        // Group by computed age and sex, not individual birth dates or records.
        $ageExpression = new Expression(
            "CASE WHEN [[birth_date]] >= '1000-01-01' AND [[birth_date]] <= :asOf
                THEN TIMESTAMPDIFF(YEAR, [[birth_date]], :ageDate) ELSE NULL END",
            [':asOf' => $date, ':ageDate' => $date]
        );
        $rows = Resident::find()->alive()
            ->select(['age' => $ageExpression, 'sex_code', 'total' => new Expression('COUNT(*)')])
            ->groupBy(['age', 'sex_code'])->asArray()->all();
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
}
