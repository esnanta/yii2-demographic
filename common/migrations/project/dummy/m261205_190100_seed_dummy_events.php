<?php

use yii\db\Migration;
use yii\db\Query;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Atomic dummy disability, marriage and death scenarios, following the household baseline.
 * Frozen status codes: alive 1, deceased 2; married 2, divorced 3, widowed 4.
 */
class m261205_190100_seed_dummy_events extends Migration
{
    private function uuid(string $prefix, int $number): string
    {
        return 'f7d20261-2050-4d00-8000-' . $prefix . sprintf('%010d', $number);
    }

    private function residents(): array
    {
        $expected = [];
        for ($family = 1; $family <= 50; ++$family) {
            $slots = [1];
            if ($family > 5) {
                $slots[] = 2;
            }
            $children = match (true) {
                $family <= 10 => 0,
                $family <= 20 => 1,
                $family <= 35 => 2,
                $family <= 45 => 3,
                default => 4,
            };
            for ($i = 0; $i < $children; ++$i) {
                $slots[] = 3 + $i;
            }
            if ($family >= 11 && $family <= 25) {
                $slots[] = 7;
            }
            foreach ($slots as $slot) {
                $number = $family * 10 + $slot;
                $expected[$number] = $this->uuid('01', $number);
            }
        }
        $query = (new Query())->from('{{%resident}}')->where(['uuid' => array_values($expected)])->orderBy('uuid')->createCommand($this->db);
        $rows = $this->db->createCommand($query->getRawSql() . ' FOR UPDATE')->queryAll();
        $byUuid = array_column($rows, null, 'uuid');
        $result = [];
        foreach ($expected as $number => $uuid) {
            $row = $byUuid[$uuid] ?? null;
            if ($row === null || (int) $row['is_deleted'] !== 0 || (int) $row['created_by'] !== 1
                || $row['notes'] !== 'Synthetic dummy resident ' . $number) {
                throw new RuntimeException('Missing or changed dummy resident: ' . $uuid);
            }
            $result[$number] = $row;
        }
        return $result;
    }

    private function marriage(?array $groom, ?array $bride, int $number, ?string $date, ?string $divorce = null): array
    {
        return [
            'groom_id' => $groom['id'] ?? null,
            'bride_id' => $bride['id'] ?? null,
            'groom_name' => $groom['resident_name'] ?? 'Dummy external groom ' . $number,
            'bride_name' => $bride['resident_name'] ?? 'Dummy external bride ' . $number,
            'proposal_date' => $date === null ? '2026-06-01' : null,
            'proposal_place' => $date === null ? 'Dummy proposal venue' : null,
            'engagement_date' => $date === null && $number % 2 === 0 ? '2026-07-01' : null,
            'engagement_place' => $date === null && $number % 2 === 0 ? 'Dummy engagement venue' : null,
            'marriage_date' => $date,
            'reception_date' => $date !== null && $number % 3 === 0 ? $date : null,
            'reception_place' => $date !== null && $number % 3 === 0 ? 'Dummy reception venue' : null,
            'divorce_date' => $divorce,
            'notes' => 'Synthetic dummy marriage ' . $number,
            'uuid' => $this->uuid('05', $number),
        ];
    }

    private function plan(array $residents): array
    {
        $events = ['resident_disability' => [], 'marriage' => [], 'deceased' => []];
        $statuses = [];
        foreach ($residents as $number => $row) {
            $statuses[$number] = [1, null];
        }
        $random = new Randomizer(new Mt19937(20261206));
        $references = [];
        // Frozen reference UUIDs from the existing reference seed, not arbitrary numeric IDs.
        for ($i = 0x45; $i <= 0x51; ++$i) {
            $uuid = '8b63a2d1-9f74-4c8e-a527-' . sprintf('%012x', $i);
            $id = (new Query())->select('id')->from('{{%disability}}')->where(['uuid' => $uuid, 'is_deleted' => 0])->scalar($this->db);
            if ($id === false) {
                throw new RuntimeException('Missing active dummy disability reference: ' . $uuid);
            }
            $references[] = (int) $id;
        }
        $selected = array_slice($random->shuffleArray(array_keys($residents)), 0, 20);
        foreach ($selected as $number) {
            $events['resident_disability'][] = [
                'resident_id' => $residents[$number]['id'],
                'disability_id' => $references[$random->getInt(0, count($references) - 1)],
                'notes' => null,
                'uuid' => $this->uuid('04', $number),
            ];
        }
        // 45 paired households: 35 ongoing, 10 ended by spouse death.
        for ($family = 6; $family <= 50; ++$family) {
            $head = $family * 10 + 1;
            $spouse = $head + 1;
            $male = (int) $residents[$head]['sex_code'] === 1 ? $head : $spouse;
            $female = $male === $head ? $spouse : $head;
            $events['marriage'][] = $this->marriage($residents[$male], $residents[$female], $family, '2020-01-01');
            $statuses[$head] = $statuses[$spouse] = [1, 2];
            if ($family <= 15) {
                $statuses[$head] = [1, 4];
                $statuses[$spouse] = [2, 2];
                $this->death($events, $residents[$spouse], $spouse);
            }
        }
        // Five single heads have two sequential divorces with external parties each.
        for ($family = 1; $family <= 5; ++$family) {
            $number = $family * 10 + 1;
            $row = $residents[$number];
            $male = (int) $row['sex_code'] === 1;
            foreach ([['2019-01-01', '2020-01-01'], ['2022-01-01', '2023-01-01']] as $index => [$date, $divorce]) {
                $events['marriage'][] = $this->marriage($male ? $row : null, $male ? null : $row, 50 + $family * 2 + $index, $date, $divorce);
            }
            $statuses[$number] = [1, 3];
            $events['marriage'][] = $this->marriage($male ? $row : null, $male ? null : $row, 70 + $family, null);
        }
        // Eight older parents and two children; no family heads.
        foreach ([117, 127, 137, 147, 157, 167, 177, 187, 113, 123] as $number) {
            $this->death($events, $residents[$number], $number);
            $statuses[$number] = [2, null];
        }
        return [$events, $statuses];
    }

    private function death(array &$events, array $resident, int $number): void
    {
        $date = max('2025-01-15', $resident['birth_date']);
        $events['deceased'][] = [
            'resident_id' => $resident['id'],
            'issued_date' => $date,
            'death_date' => $date,
            'burial_date' => $number % 3 === 0 ? null : (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d'),
            'burial_place' => $number % 3 === 0 ? null : 'Dummy cemetery',
            'notes' => 'Synthetic dummy death ' . $number,
            'uuid' => $this->uuid('06', $number),
        ];
    }

    private function assertStatus(array $row, array $expected): void
    {
        $actual = [(int) $row['life_status'], $row['marital_status'] === null ? null : (int) $row['marital_status']];
        if ($actual !== $expected) {
            throw new RuntimeException('Unexpected dummy resident status: ' . $row['uuid']);
        }
    }

    private function assertNoExternalLegalEvents(array $residents, array $events): void
    {
        $ids = array_column($residents, 'id');
        foreach (['marriage', 'deceased'] as $table) {
            $condition = $table === 'marriage'
                ? ['or', ['groom_id' => $ids], ['bride_id' => $ids]]
                : ['resident_id' => $ids];
            $query = (new Query())->from('{{%' . $table . '}}')->where($condition)
                ->andWhere(['not in', 'uuid', array_column($events[$table], 'uuid')])->createCommand($this->db);
            if ($this->db->createCommand($query->getRawSql() . ' FOR UPDATE')->queryOne() !== false) {
                throw new RuntimeException('External legal event references dummy residents: ' . $table);
            }
        }
    }

    private function updateStatus(array $resident, array $status): void
    {
        $current = [(int) $resident['life_status'], $resident['marital_status'] === null ? null : (int) $resident['marital_status']];
        if ($current === $status) {
            return;
        }
        $count = $this->db->createCommand()->update('{{%resident}}', [
            'life_status' => $status[0],
            'marital_status' => $status[1],
            'updated_at' => gmdate('Y-m-d H:i:s'),
            'updated_by' => 1,
            'verlock' => (int) $resident['verlock'] + 1,
        ], ['id' => $resident['id'], 'verlock' => $resident['verlock']])->execute();
        if ($count !== 1) {
            throw new RuntimeException('Unable to update dummy resident status: ' . $resident['uuid']);
        }
    }

    public function safeUp()
    {
        if (!(new Query())->from('{{%user}}')->where(['id' => 1])->exists($this->db)) {
            throw new RuntimeException('Dummy seed requires starter-kit administrator ID 1.');
        }
        $residents = $this->residents();
        [$events, $statuses] = $this->plan($residents);
        $this->assertNoExternalLegalEvents($residents, $events);
        foreach ($residents as $row) {
            $this->assertStatus($row, [1, null]);
        }
        $audit = ['created_at' => gmdate('Y-m-d H:i:s'), 'created_by' => 1, 'is_deleted' => 0, 'verlock' => 0];
        foreach ($events as $table => $rows) {
            if (count($rows) !== ['resident_disability' => 20, 'marriage' => 60, 'deceased' => 20][$table]) {
                throw new RuntimeException('Unexpected dummy event count: ' . $table);
            }
            foreach ($rows as $row) {
                $this->db->createCommand()->insert('{{%' . $table . '}}', $row + $audit)->execute();
            }
            echo '    > Inserted ' . count($rows) . ' dummy ' . $table . " rows.\n";
        }
        foreach ($residents as $number => $row) {
            $this->updateStatus($row, $statuses[$number]);
        }
    }

    public function safeDown()
    {
        $residents = $this->residents();
        [$events, $statuses] = $this->plan($residents);
        $this->assertNoExternalLegalEvents($residents, $events);
        foreach ($residents as $number => $row) {
            $this->assertStatus($row, $statuses[$number]);
        }
        foreach ($events as $table => $rows) {
            foreach ($rows as $expected) {
                $query = (new Query())->from('{{%' . $table . '}}')->where(['uuid' => $expected['uuid']])->createCommand($this->db);
                $row = $this->db->createCommand($query->getRawSql() . ' FOR UPDATE')->queryOne();
                if ($row === false || (int) $row['created_by'] !== 1 || (int) $row['is_deleted'] !== 0
                    || (int) $row['verlock'] !== 0 || $row['updated_at'] !== null) {
                    throw new RuntimeException('Missing or modified dummy event: ' . $expected['uuid']);
                }
                foreach ($expected as $column => $value) {
                    if (($value === null) !== ($row[$column] === null) || (string) $value !== (string) $row[$column]) {
                        throw new RuntimeException('Modified dummy event: ' . $expected['uuid'] . '/' . $column);
                    }
                }
            }
        }
        foreach (array_reverse($events, true) as $table => $rows) {
            $this->delete('{{%' . $table . '}}', ['uuid' => array_column($rows, 'uuid')]);
        }
        foreach ($residents as $row) {
            $this->updateStatus($row, [1, null]);
        }
    }
}
