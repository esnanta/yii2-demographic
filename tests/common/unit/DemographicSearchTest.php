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
    public function testMasterFiltersAndResidentDisability(): void
    {
        $transaction = Resident::getDb()->beginTransaction();
        try {
            $tag = 'Synthetic master search ' . bin2hex(random_bytes(5));
            $save = function ($record) {
                $this->assertTrue($record->save(), json_encode($record->getErrors()));
                return $record;
            };
            $check = function ($search, array $filters, array $ids, string $visibility = 'active'): void {
                $provider = $search->search([$search->formName() => $filters], $visibility);
                $this->assertSame($ids, array_map(static fn ($row) => (int) $row->id, $provider->getModels()), $search->formName());
                $this->assertSame(count($ids), $provider->getTotalCount());
                $this->assertSame([1, 100], $provider->pagination->pageSizeLimit);
            };
            foreach (['Religion', 'Education', 'Occupation', 'Nationality', 'Disability', 'Province'] as $name) {
                $model = 'common\\models\\' . $name;
                $search = 'backend\\models\\search\\' . $name . 'Search';
                $active = $save(new $model(['title' => $tag . ' A']));
                $deleted = $save(new $model(['title' => $tag . ' B']));
                $this->assertTrue($deleted->softDelete());
                $check(new $search(), ['title' => $tag], [(int) $active->id]);
                $check(new $search(), ['title' => $tag], [(int) $deleted->id], 'deleted');
                $check(new $search(), ['title' => $tag], [(int) $active->id, (int) $deleted->id], 'all');
                $check(new $search(), ['title' => ['invalid']], []);
            }
            $province = $save(new \common\models\Province(['title' => $tag . ' parent']));
            $other = $save(new \common\models\Province(['title' => $tag . ' alternate']));
            foreach (['Regency' => 'province_id', 'District' => 'regency_id', 'Village' => 'district_id'] as $name => $field) {
                $model = 'common\\models\\' . $name;
                $search = 'backend\\models\\search\\' . $name . 'Search';
                $first = $save(new $model(['title' => $tag . ' A', $field => $province->id]));
                $second = $save(new $model(['title' => $tag . ' B', $field => $other->id]));
                $check(new $search(), ['title' => $tag, $field => $province->id], [(int) $first->id]);
                $check(new $search(), ['title' => $tag, $field => $other->id], [(int) $second->id]);
                $check(new $search(), [$field => -1], []);
                $province = $first;
                $other = $second;
            }

            // Use existing income ranges rather than creating an overlapping range.
            $income = \common\models\Income::find()->orderBy('id')->one();
            $this->assertNotNull($income);
            $provider = (new \backend\models\search\IncomeSearch())->search(['IncomeSearch' => ['min_amount' => $income->min_amount]]);
            $this->assertContains((int) $income->id, array_map(static fn ($row) => (int) $row->id, $provider->getModels()));
            foreach ($provider->getModels() as $row) {
                $this->assertSame((string) $income->min_amount, (string) $row->min_amount);
            }
            $check(new \backend\models\search\IncomeSearch(), ['min_amount' => -1], []);

            $resident = $save(new Resident(['resident_name' => $tag]));
            $disability = $save(new \common\models\Disability(['title' => $tag . ' disability']));
            $record = $save(new \common\models\ResidentDisability(['resident_id' => $resident->id, 'disability_id' => $disability->id]));
            $filters = ['resident_id' => $resident->id, 'disability_id' => $disability->id];
            $check(new \backend\models\search\ResidentDisabilitySearch(), $filters, [(int) $record->id]);
            $this->assertTrue($record->softDelete());
            $check(new \backend\models\search\ResidentDisabilitySearch(), $filters, []);
            $check(new \backend\models\search\ResidentDisabilitySearch(), $filters, [(int) $record->id], 'deleted');
            $check(new \backend\models\search\ResidentDisabilitySearch(), ['resident_id' => -1], []);
        } finally {
            $transaction->rollBack();
        }
    }

}
