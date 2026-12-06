<?php

namespace frontend\models;

use common\helpers\SexCodeHelper;
use common\models\Deceased;
use common\models\Family;
use common\models\FamilyMember;
use common\models\Marriage;
use common\models\Resident;
use DateTimeImmutable;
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
}
