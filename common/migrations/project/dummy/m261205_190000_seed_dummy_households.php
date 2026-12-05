<?php

use yii\db\Migration;
use yii\db\Query;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Synthetic household baseline. No application ActiveRecord writes or global RNG state.
 */
class m261205_190000_seed_dummy_households extends Migration
{
    private const DATE = '2026-12-05';
    private const SEED = 20261205;
    // Frozen schema codes, matching FamilyRelationshipHelper at migration creation.
    private const HEAD = 1;
    private const HUSBAND = 2;
    private const WIFE = 3;
    private const CHILD = 4;
    private const PARENT = 7;

    public static function uuid(string $table, int $number): string
    {
        $prefix = ['resident' => '01', 'family' => '02', 'family_member' => '03'][$table];
        return 'f7d20261-2050-4d00-8000-' . $prefix . sprintf('%010d', $number);
    }

    private function reference(string $table, array $condition): int
    {
        $rows = (new Query())->from('{{%' . $table . '}}')->where($condition)->limit(2)->all($this->db);
        if (count($rows) !== 1 || (int) $rows[0]['is_deleted'] !== 0) {
            throw new RuntimeException('Missing, ambiguous or deleted dummy reference: ' . $table . '/' . json_encode($condition));
        }
        return (int) $rows[0]['id'];
    }

    private function references(): array
    {
        $refs = [];
        foreach ([
            'religion' => ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan terhadap Tuhan Yang Maha Esa'],
            'education' => ['Tidak/Belum Sekolah', 'Belum Tamat SD/Sederajat', 'Tamat SD/Sederajat', 'SLTP/Sederajat', 'SLTA/Sederajat', 'Diploma I/II', 'Akademi/Diploma III/S. Muda', 'Diploma IV/Strata I', 'Strata II', 'Strata III'],
            'occupation' => ['Tidak Bekerja', 'Nelayan', 'Petani', 'Peternak', 'PNS/TNI/Polri', 'Karyawan Swasta', 'Pedagang Kecil', 'Pedagang Besar', 'Wiraswasta', 'Wirausaha', 'Buruh', 'Pensiunan', 'Tenaga Kerja Indonesia', 'Lainnya'],
            'nationality' => ['Warga Negara Indonesia (WNI)', 'Warga Negara Asing (WNA)'],
        ] as $table => $titles) {
            foreach ($titles as $title) {
                $refs[$table][] = $this->reference($table, ['title' => $title]);
            }
        }
        foreach ([0, 1, 500000, 1000000, 2000000, 5000000, 20000001] as $minimum) {
            $refs['income'][] = $this->reference('income', ['min_amount' => $minimum]);
        }
        $condition = [];
        foreach (['province' => 'Aceh', 'regency' => 'Lhokseumawe', 'district' => 'Muara Satu', 'village' => 'Batuphat Barat'] as $table => $title) {
            $id = $this->reference($table, ['title' => $title] + $condition);
            $refs['geo'][$table . '_id'] = $id;
            $condition = [$table . '_id' => $id];
        }
        return $refs;
    }

    private function name(Randomizer $random, int $sex, bool $foreign): string
    {
        $first = $foreign
            ? ($sex === 1 ? ['Daniel', 'Adam', 'Thomas', 'Omar', 'David'] : ['Anna', 'Sara', 'Maria', 'Emma', 'Lina'])
            : ($sex === 1 ? ['Ahmad', 'Muhammad', 'Fauzan', 'Rizki', 'Fikri', 'Hasan', 'Irwan', 'Yusuf', 'Ridwan', 'Arif']
                : ['Siti', 'Nur', 'Aisyah', 'Rahma', 'Fatimah', 'Dewi', 'Putri', 'Nadia', 'Zahra', 'Rina']);
        $last = $foreign ? ['Tan', 'Lee', 'Martin', 'Ali', 'Hassan']
            : ['Pratama', 'Hidayat', 'Saputra', 'Ramadhan', 'Maulana', 'Utami', 'Safitri', 'Nugraha', 'Akbar', 'Ananda'];
        return $first[$random->getInt(0, count($first) - 1)] . ' ' . $last[$random->getInt(0, count($last) - 1)];
    }

    private function person(Randomizer $random, array $refs, int $number, int $sex, int $age, bool $foreign): array
    {
        $education = $age < 6 ? 0 : ($age < 12 ? 1 : ($age < 15 ? 2 : ($age < 18 ? 3 : $random->getInt(0, $age < 23 ? 7 : 9))));
        $occupation = $age < 18 ? 0 : $random->getInt(0, 13);
        if ($age < 60 && $occupation === 11) {
            $occupation = 5;
        }
        $income = $age < 18 || $occupation === 0 ? 0 : $random->getInt(1, 6);
        return [
            'identity_number' => $foreign && $number % 2 === 0 ? null : sprintf('0000000001%06d', $number),
            'resident_name' => $this->name($random, $sex, $foreign),
            'sex_code' => $sex,
            'birth_place' => $foreign ? 'Overseas' : ['Lhokseumawe', 'Banda Aceh', 'Bireuen', 'Langsa', 'Medan'][$random->getInt(0, 4)],
            'birth_date' => (new DateTimeImmutable(self::DATE))->modify('-' . $age . ' years')->modify('-' . $random->getInt(0, 364) . ' days')->format('Y-m-d'),
            'blood_type' => $number % 9 === 0 ? null : $random->getInt(1, 13),
            'religion_id' => $refs['religion'][$random->getInt(0, 6)],
            'education_id' => $refs['education'][$education],
            'occupation_id' => $refs['occupation'][$occupation],
            'income_id' => $number % 11 === 0 ? null : $refs['income'][$income],
            'nationality_id' => $refs['nationality'][(int) $foreign],
            'passport_number' => $foreign ? 'DUMMY-P-' . $number : null,
            'stay_permit_number' => $foreign && $number % 3 !== 0 ? 'DUMMY-KIT-' . $number : null,
            'father_name' => null,
            'mother_name' => null,
            'marital_status' => null,
            'life_status' => 1, // Alive; legal event migrations establish derived statuses later.
            'notes' => 'Synthetic dummy resident ' . $number,
            'uuid' => self::uuid('resident', $number),
        ];
    }

    /**
     * Stable family slots: 1 head, 2 spouse, 3–6 children, 7 parent.
     * Resident number = family number * 10 + slot.
     */
    public function dataset(): array
    {
        $refs = $this->references();
        $random = new Randomizer(new Mt19937(self::SEED));
        $residents = $families = $members = [];
        for ($family = 1; $family <= 50; ++$family) {
            $headSex = $family % 5 === 0 ? 2 : 1;
            $headAge = $family <= 5 ? $random->getInt(30, 70) : $random->getInt(39, 54);
            $roles = [1 => [$headSex, $headAge, self::HEAD]];
            if ($family > 5) {
                $roles[2] = [3 - $headSex, $headAge + $random->getInt(-4, 4), $headSex === 1 ? self::WIFE : self::HUSBAND];
            }
            $children = match (true) {
                $family <= 10 => 0,
                $family <= 20 => 1,
                $family <= 35 => 2,
                $family <= 45 => 3,
                default => 4,
            };
            for ($child = 0; $child < $children; ++$child) {
                $roles[3 + $child] = [$random->getInt(1, 2), $random->getInt(1, min(22, $headAge - 22)), self::CHILD];
            }
            if ($family >= 11 && $family <= 25) {
                $roles[7] = [$random->getInt(1, 2), $headAge + $random->getInt(23, 32), self::PARENT];
            }
            foreach ($roles as $slot => [$sex, $age, $role]) {
                $number = $family * 10 + $slot;
                $foreign = $slot === 2 && $family >= 6 && $family <= 15;
                $residents[$number] = $this->person($random, $refs, $number, $sex, $age, $foreign);
                $members[$number] = [
                    'family' => $family,
                    'resident' => $number,
                    'family_relationship' => $role,
                    'start_date' => max('2020-01-01', $residents[$number]['birth_date']),
                    'end_date' => null,
                    'notes' => null,
                    'uuid' => self::uuid('family_member', $number),
                ];
            }
            foreach ($roles as $slot => [, , $role]) {
                if ($role === self::CHILD) {
                    $number = $family * 10 + $slot;
                    $residents[$number]['father_name'] = $residents[$family * 10 + ($headSex === 1 ? 1 : 2)]['resident_name'];
                    $residents[$number]['mother_name'] = $residents[$family * 10 + ($headSex === 2 ? 1 : 2)]['resident_name'];
                }
            }
            $families[$family] = $refs['geo'] + [
                'head' => $family * 10 + 1,
                'family_register_number' => sprintf('0000000002%06d', $family),
                'address' => 'Dummy household ' . $family . ', Batuphat Barat',
                'rt' => sprintf('%03d', $random->getInt(1, 12)),
                'rw' => sprintf('%03d', $random->getInt(1, 4)),
                'postal_code' => null,
                'issued_date' => '2020-01-01',
                'notes' => 'Synthetic dummy family ' . $family,
                'uuid' => self::uuid('family', $family),
            ];
        }
        if (count($residents) !== 200 || count($families) !== 50 || count($members) !== 200) {
            throw new RuntimeException('Unexpected dummy household counts.');
        }
        return ['resident' => $residents, 'family' => $families, 'family_member' => $members];
    }

    private function materialize(array $data, array $residentIds, array $familyIds, string $table): array
    {
        if ($table === 'family') {
            $data['head_id'] = $residentIds[$data['head']];
            unset($data['head']);
        } elseif ($table === 'family_member') {
            $data['resident_id'] = $residentIds[$data['resident']];
            $data['family_id'] = $familyIds[$data['family']];
            unset($data['resident'], $data['family']);
        }
        return $data;
    }

    public function safeUp()
    {
        if (!(new Query())->from('{{%user}}')->where(['id' => 1])->exists($this->db)) {
            throw new RuntimeException('Dummy seed requires starter-kit administrator ID 1.');
        }
        $dataset = $this->dataset();
        $audit = ['created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => 1, 'is_deleted' => 0, 'verlock' => 0];
        $ids = ['resident' => [], 'family' => []];
        foreach ($dataset as $table => $rows) {
            foreach ($rows as $number => $data) {
                $row = $this->materialize($data, $ids['resident'], $ids['family'], $table);
                // Unique constraints reject UUID and synthetic number collisions atomically.
                $this->db->createCommand()->insert('{{%' . $table . '}}', $row + $audit)->execute();
                if ($table !== 'family_member') {
                    $ids[$table][$number] = (int) $this->db->getLastInsertID();
                }
            }
            echo '    > Inserted ' . count($rows) . ' dummy ' . $table . " rows.\n";
        }
    }

    public function safeDown()
    {
        $dataset = $this->dataset();
        $ids = ['resident' => [], 'family' => []];
        // Preflight every owned row before deleting any. FK constraints protect external dependents.
        foreach ($dataset as $table => $rows) {
            foreach ($rows as $number => $data) {
                $expected = $this->materialize($data, $ids['resident'], $ids['family'], $table);
                $query = (new Query())->from('{{%' . $table . '}}')->where(['uuid' => $data['uuid']])->createCommand($this->db);
                $row = $this->db->createCommand($query->getRawSql() . ' FOR UPDATE')->queryOne();
                if ($row === false || (int) $row['is_deleted'] !== 0 || (int) $row['created_by'] !== 1) {
                    throw new RuntimeException('Missing or modified dummy row: ' . $table . '/' . $data['uuid']);
                }
                foreach ($expected as $column => $value) {
                    if (($row[$column] === null) !== ($value === null) || (string) $row[$column] !== (string) $value) {
                        throw new RuntimeException('Modified dummy row: ' . $table . '/' . $data['uuid'] . '/' . $column);
                    }
                }
                // Resident status migrations may legitimately advance versions even after reverting
                // their business state. Never reset versions or delete a changed business row.
                if ($table !== 'resident' && ((int) $row['verlock'] !== 0 || $row['updated_at'] !== null)) {
                    throw new RuntimeException('Modified dummy row version: ' . $table . '/' . $data['uuid']);
                }
                if ($table !== 'family_member') {
                    $ids[$table][$number] = (int) $row['id'];
                }
            }
        }
        foreach (array_reverse($dataset, true) as $table => $rows) {
            $this->delete('{{%' . $table . '}}', ['uuid' => array_column($rows, 'uuid')]);
        }
    }
}
