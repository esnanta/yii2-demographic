<?php

namespace tests\common\unit;

use Codeception\Test\Unit;
use backend\models\search\ResidentSearch;
use backend\models\search\FamilySearch;
use backend\models\search\DeceasedSearch;
use backend\models\search\MarriageSearch;
use backend\models\search\FamilyMemberSearch;
use common\models\Resident;
use common\models\Family;
use common\models\Deceased;
use common\models\Marriage;
use common\models\FamilyMember;
use common\helpers\FamilyRelationshipHelper;

class DemographicSearchTest extends Unit
{
    public function testResidentFiltersVisibilityAndPagination(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $name = 'Synthetic search ' . bin2hex(random_bytes(6));
            $prefix = '000' . random_int(100000000, 999999999);
            $ids = [];
            for ($i = 1; $i <= 3; $i++) {
                $resident = new Resident(['resident_name' => $name, 'identity_number' => $prefix . sprintf('%04d', $i), 'birth_date' => '2000-01-01']);
                $this->assertTrue($resident->save(), json_encode($resident->getErrors()));
                $ids[] = (int) $resident->id;
            }
            $this->assertTrue($resident->softDelete());
            foreach (['active' => array_slice($ids, 0, 2), 'deleted' => [$ids[2]], 'all' => $ids] as $visibility => $expected) {
                $provider = (new ResidentSearch())->search(['ResidentSearch' => ['resident_name' => $name]], $visibility);
                $this->assertSame(20, $provider->pagination->defaultPageSize);
                $this->assertSame([1, 100], $provider->pagination->pageSizeLimit);
                $this->assertSame(count($expected), $provider->getTotalCount());
                $this->assertSame($expected, array_map(static fn ($row) => (int) $row->id, $provider->getModels()));
            }
            $provider = (new ResidentSearch())->search(['ResidentSearch' => ['identity_number' => $prefix . '0002']]);
            $this->assertSame([$ids[1]], array_map(static fn ($row) => (int) $row->id, $provider->getModels()));
            foreach (['birth_date' => '2000-02-30', 'religion_id' => -1, 'sex_code' => 999] as $field => $value) {
                $provider = (new ResidentSearch())->search(['ResidentSearch' => [$field => $value]]);
                $this->assertSame(0, $provider->getTotalCount());
            }
            $provider = (new ResidentSearch())->search(['ResidentSearch' => ['resident_name' => $name]]);
            $provider->pagination->setPageSize(1);
            $provider->pagination->setPage(1);
            $this->assertSame([$ids[1]], array_map(static fn ($row) => (int) $row->id, $provider->getModels()));
        } finally {
            $transaction->rollBack();
        }
    }

    public function testFamilyMembershipMarriageAndDeathFilters(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $save = function ($record) {
                $this->assertTrue($record->save(), json_encode($record->getErrors()));
                return $record;
            };
            $resident = $save(new Resident(['resident_name' => 'Synthetic search resident']));
            $family = $save(new Family(['notes' => 'Synthetic search family']));
            $member = $save(new FamilyMember([
                'family_id' => $family->id,
                'resident_id' => $resident->id,
                'family_relationship' => FamilyRelationshipHelper::OTHER,
                'start_date' => '2000-01-01',
            ]));
            $marriage = $save(new Marriage([
                'groom_id' => $resident->id,
                'groom_name' => $resident->resident_name,
                'bride_name' => 'Synthetic external spouse',
                'proposal_date' => '2001-01-01',
            ]));
            $death = $save(new Deceased(['resident_id' => $resident->id, 'death_date' => '2020-01-01']));
            $cases = [
                [new FamilySearch(), ['notes' => $family->notes], $family->id],
                [new FamilyMemberSearch(), ['family_id' => $family->id, 'resident_id' => $resident->id], $member->id],
                [new MarriageSearch(), ['groom_id' => $resident->id, 'recordStage' => 'proposal', 'partyType' => 'external'], $marriage->id],
                [new MarriageSearch(), ['groom_id' => $resident->id, 'recordStage' => 'confirmed'], null],
                [new DeceasedSearch(), ['resident_id' => $resident->id, 'deathFrom' => '2020-01-01', 'deathTo' => '2020-01-01', 'burialInformation' => 'undated'], $death->id],
                [new DeceasedSearch(), ['resident_id' => $resident->id, 'deathFrom' => '2020-01-02'], null],
                [new DeceasedSearch(), ['deathFrom' => '2020-01-02', 'deathTo' => '2020-01-01'], null],
                [new FamilyMemberSearch(), ['membershipStatus' => 'invalid'], null],
            ];
            foreach ($cases as [$search, $filters, $id]) {
                $provider = $search->search([$search->formName() => $filters]);
                $this->assertSame($id === null ? [] : [(int) $id], array_map(static fn ($row) => (int) $row->id, $provider->getModels()), $search->formName() . ': ' . json_encode($filters));
            }
        } finally {
            $transaction->rollBack();
        }
    }
}
