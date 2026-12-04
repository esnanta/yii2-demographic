<?php

use yii\db\Migration;
use yii\db\Query;

class m261201_100600_seed_demographic_reference_data extends Migration
{
    private const SEEDS = [
        'religion' => [
            'Islam' => '8b63a2d1-9f74-4c8e-a527-000000000001',
            'Kristen' => '8b63a2d1-9f74-4c8e-a527-000000000002',
            'Katolik' => '8b63a2d1-9f74-4c8e-a527-000000000003',
            'Hindu' => '8b63a2d1-9f74-4c8e-a527-000000000004',
            'Buddha' => '8b63a2d1-9f74-4c8e-a527-000000000005',
            'Konghucu' => '8b63a2d1-9f74-4c8e-a527-000000000006',
            'Kepercayaan terhadap Tuhan Yang Maha Esa' => '8b63a2d1-9f74-4c8e-a527-000000000007',
        ],
        'education' => [
            'Tidak/Belum Sekolah' => '8b63a2d1-9f74-4c8e-a527-000000000008',
            'Belum Tamat SD/Sederajat' => '8b63a2d1-9f74-4c8e-a527-000000000009',
            'Tamat SD/Sederajat' => '8b63a2d1-9f74-4c8e-a527-00000000000a',
            'SLTP/Sederajat' => '8b63a2d1-9f74-4c8e-a527-00000000000b',
            'SLTA/Sederajat' => '8b63a2d1-9f74-4c8e-a527-00000000000c',
            'Diploma I/II' => '8b63a2d1-9f74-4c8e-a527-00000000000d',
            'Akademi/Diploma III/S. Muda' => '8b63a2d1-9f74-4c8e-a527-00000000000e',
            'Diploma IV/Strata I' => '8b63a2d1-9f74-4c8e-a527-00000000000f',
            'Strata II' => '8b63a2d1-9f74-4c8e-a527-000000000010',
            'Strata III' => '8b63a2d1-9f74-4c8e-a527-000000000011',
        ],
        'occupation' => [
            'Tidak Bekerja' => '8b63a2d1-9f74-4c8e-a527-000000000034',
            'Nelayan' => '8b63a2d1-9f74-4c8e-a527-000000000035',
            'Petani' => '8b63a2d1-9f74-4c8e-a527-000000000036',
            'Peternak' => '8b63a2d1-9f74-4c8e-a527-00000000001b',
            'PNS/TNI/Polri' => '8b63a2d1-9f74-4c8e-a527-000000000037',
            'Karyawan Swasta' => '8b63a2d1-9f74-4c8e-a527-000000000020',
            'Pedagang Kecil' => '8b63a2d1-9f74-4c8e-a527-000000000038',
            'Pedagang Besar' => '8b63a2d1-9f74-4c8e-a527-000000000039',
            'Wiraswasta' => '8b63a2d1-9f74-4c8e-a527-000000000030',
            'Wirausaha' => '8b63a2d1-9f74-4c8e-a527-00000000003a',
            'Buruh' => '8b63a2d1-9f74-4c8e-a527-00000000003b',
            'Pensiunan' => '8b63a2d1-9f74-4c8e-a527-000000000015',
            'Tenaga Kerja Indonesia' => '8b63a2d1-9f74-4c8e-a527-00000000003c',
            'Lainnya' => '8b63a2d1-9f74-4c8e-a527-00000000003d',
        ],
        'nationality' => [
            'Warga Negara Indonesia (WNI)' => '8b63a2d1-9f74-4c8e-a527-000000000032',
            'Warga Negara Asing (WNA)' => '8b63a2d1-9f74-4c8e-a527-000000000033',
        ],
        'disability' => [
            'Netra' => '8b63a2d1-9f74-4c8e-a527-000000000045',
            'Rungu' => '8b63a2d1-9f74-4c8e-a527-000000000046',
            'Grahita Ringan' => '8b63a2d1-9f74-4c8e-a527-000000000047',
            'Grahita Sedang' => '8b63a2d1-9f74-4c8e-a527-000000000048',
            'Daksa Ringan' => '8b63a2d1-9f74-4c8e-a527-000000000049',
            'Daksa Sedang' => '8b63a2d1-9f74-4c8e-a527-00000000004a',
            'Laras' => '8b63a2d1-9f74-4c8e-a527-00000000004b',
            'Wicara' => '8b63a2d1-9f74-4c8e-a527-00000000004c',
            'Disabilitas Ganda' => '8b63a2d1-9f74-4c8e-a527-00000000004d',
            'Hiperaktif' => '8b63a2d1-9f74-4c8e-a527-00000000004e',
            'Kesulitan Belajar' => '8b63a2d1-9f74-4c8e-a527-00000000004f',
            'Sindrom Down' => '8b63a2d1-9f74-4c8e-a527-000000000050',
            'Autisme' => '8b63a2d1-9f74-4c8e-a527-000000000051',
        ],
    ];

    private const INCOME_SEEDS = [
        'Kurang dari Rp500.000' => ['uuid' => '8b63a2d1-9f74-4c8e-a527-00000000003e', 'min_amount' => 1, 'max_amount' => 499999],
        'Rp500.000–Rp999.999' => ['uuid' => '8b63a2d1-9f74-4c8e-a527-00000000003f', 'min_amount' => 500000, 'max_amount' => 999999],
        'Rp1.000.000–Rp1.999.999' => ['uuid' => '8b63a2d1-9f74-4c8e-a527-000000000040', 'min_amount' => 1000000, 'max_amount' => 1999999],
        'Rp2.000.000–Rp4.999.999' => ['uuid' => '8b63a2d1-9f74-4c8e-a527-000000000041', 'min_amount' => 2000000, 'max_amount' => 4999999],
        'Rp5.000.000–Rp20.000.000' => ['uuid' => '8b63a2d1-9f74-4c8e-a527-000000000042', 'min_amount' => 5000000, 'max_amount' => 20000000],
        'Lebih dari Rp20.000.000' => ['uuid' => '8b63a2d1-9f74-4c8e-a527-000000000043', 'min_amount' => 20000001, 'max_amount' => null],
        'Tidak Berpenghasilan' => ['uuid' => '8b63a2d1-9f74-4c8e-a527-000000000044', 'min_amount' => 0, 'max_amount' => 0],
    ];

    private function seedRecords(): array
    {
        $records = [];
        foreach (self::SEEDS as $name => $seeds) {
            foreach ($seeds as $title => $uuid) {
                $records[$name][$title] = ['uuid' => $uuid];
            }
        }
        $records['income'] = self::INCOME_SEEDS;

        return $records;
    }

    public function safeUp()
    {
        $createdAt = gmdate('Y-m-d H:i:s');
        foreach ($this->seedRecords() as $name => $records) {
            $table = '{{%' . $name . '}}';
            $columns = ['title', 'description', 'created_at', 'created_by', 'is_deleted', 'verlock', 'uuid'];
            if ($name === 'income') {
                $columns = array_merge($columns, ['min_amount', 'max_amount']);
            }
            $rows = [];
            $skipped = 0;
            echo "Seeding {$name}:\n";
            foreach ($records as $title => $record) {
                $uuid = $record['uuid'];
                // Reject UUID collisions rather than claiming ownership of existing rows.
                if ((new Query())->from($table)->where(['uuid' => $uuid])->exists($this->db)) {
                    throw new \RuntimeException('Seed UUID already exists in ' . $name . ': ' . $uuid);
                }
                // Do not silently create duplicates or revive soft-deleted references.
                if ((new Query())->from($table)->where(['title' => $title])->exists($this->db)) {
                    echo '    > Skipped existing title: ' . $title . PHP_EOL;
                    ++$skipped;
                    continue;
                }
                $row = [$title, null, $createdAt, 1, false, 0, $uuid];
                if ($name === 'income') {
                    $row[] = $record['min_amount'];
                    $row[] = $record['max_amount'];
                }
                $rows[] = $row;
            }
            if ($rows !== []) {
                $this->batchInsert($table, $columns, $rows);
            }
            echo sprintf("    > Inserted: %d; Skipped: %d\n", count($rows), $skipped);
        }
    }

    public function safeDown()
    {
        foreach (array_reverse($this->seedRecords(), true) as $name => $records) {
            $table = '{{%' . $name . '}}';
            // Refuse rollback if seeded references have been edited or soft-deleted.
            foreach ($records as $title => $record) {
                $uuid = $record['uuid'];
                $row = (new Query())->from($table)->where(['uuid' => $uuid])->one($this->db);
                if ($row !== false && ($row['title'] !== $title
                    || $row['description'] !== null || $row['updated_at'] !== null
                    || (int) $row['is_deleted'] !== 0
                    || ($name === 'income' && ((string) $row['min_amount'] !== (string) $record['min_amount']
                        || ($row['max_amount'] === null ? null : (string) $row['max_amount']) !== ($record['max_amount'] === null ? null : (string) $record['max_amount']))))) {
                    throw new \RuntimeException('Seed row has been modified: ' . $name . '/' . $uuid);
                }
            }
            // Existing foreign keys prevent deletion of references used by resident records.
            $this->delete($table, ['uuid' => array_column($records, 'uuid')]);
        }
    }
}
