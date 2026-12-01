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
            'Belum/Tidak Bekerja' => '8b63a2d1-9f74-4c8e-a527-000000000012',
            'Mengurus Rumah Tangga' => '8b63a2d1-9f74-4c8e-a527-000000000013',
            'Pelajar/Mahasiswa' => '8b63a2d1-9f74-4c8e-a527-000000000014',
            'Pensiunan' => '8b63a2d1-9f74-4c8e-a527-000000000015',
            'Pegawai Negeri Sipil' => '8b63a2d1-9f74-4c8e-a527-000000000016',
            'Tentara Nasional Indonesia' => '8b63a2d1-9f74-4c8e-a527-000000000017',
            'Kepolisian RI' => '8b63a2d1-9f74-4c8e-a527-000000000018',
            'Perdagangan' => '8b63a2d1-9f74-4c8e-a527-000000000019',
            'Petani/Pekebun' => '8b63a2d1-9f74-4c8e-a527-00000000001a',
            'Peternak' => '8b63a2d1-9f74-4c8e-a527-00000000001b',
            'Nelayan/Perikanan' => '8b63a2d1-9f74-4c8e-a527-00000000001c',
            'Industri' => '8b63a2d1-9f74-4c8e-a527-00000000001d',
            'Konstruksi' => '8b63a2d1-9f74-4c8e-a527-00000000001e',
            'Transportasi' => '8b63a2d1-9f74-4c8e-a527-00000000001f',
            'Karyawan Swasta' => '8b63a2d1-9f74-4c8e-a527-000000000020',
            'Karyawan BUMN' => '8b63a2d1-9f74-4c8e-a527-000000000021',
            'Karyawan BUMD' => '8b63a2d1-9f74-4c8e-a527-000000000022',
            'Karyawan Honorer' => '8b63a2d1-9f74-4c8e-a527-000000000023',
            'Buruh Harian Lepas' => '8b63a2d1-9f74-4c8e-a527-000000000024',
            'Buruh Tani/Perkebunan' => '8b63a2d1-9f74-4c8e-a527-000000000025',
            'Buruh Nelayan/Perikanan' => '8b63a2d1-9f74-4c8e-a527-000000000026',
            'Buruh Peternakan' => '8b63a2d1-9f74-4c8e-a527-000000000027',
            'Guru' => '8b63a2d1-9f74-4c8e-a527-000000000028',
            'Dosen' => '8b63a2d1-9f74-4c8e-a527-000000000029',
            'Dokter' => '8b63a2d1-9f74-4c8e-a527-00000000002a',
            'Bidan' => '8b63a2d1-9f74-4c8e-a527-00000000002b',
            'Perawat' => '8b63a2d1-9f74-4c8e-a527-00000000002c',
            'Apoteker' => '8b63a2d1-9f74-4c8e-a527-00000000002d',
            'Sopir' => '8b63a2d1-9f74-4c8e-a527-00000000002e',
            'Pedagang' => '8b63a2d1-9f74-4c8e-a527-00000000002f',
            'Wiraswasta' => '8b63a2d1-9f74-4c8e-a527-000000000030',
            'Pekerjaan Lainnya' => '8b63a2d1-9f74-4c8e-a527-000000000031',
        ],
        'nationality' => [
            'Warga Negara Indonesia (WNI)' => '8b63a2d1-9f74-4c8e-a527-000000000032',
            'Warga Negara Asing (WNA)' => '8b63a2d1-9f74-4c8e-a527-000000000033',
        ],
    ];

    public function safeUp()
    {
        $createdAt = gmdate('Y-m-d H:i:s');
        foreach (self::SEEDS as $name => $records) {
            $table = '{{%' . $name . '}}';
            $rows = [];
            $skipped = 0;
            echo "Seeding {$name}:\n";
            foreach ($records as $title => $uuid) {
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
                $rows[] = [$title, null, $createdAt, null, false, $uuid];
            }
            if ($rows !== []) {
                $this->batchInsert($table, ['title', 'description', 'created_at', 'created_by', 'is_deleted', 'uuid'], $rows);
            }
            echo sprintf("    > Inserted: %d; Skipped: %d\n", count($rows), $skipped);
        }
    }

    public function safeDown()
    {
        foreach (array_reverse(self::SEEDS, true) as $name => $records) {
            $table = '{{%' . $name . '}}';
            // Refuse rollback if seeded references have been edited or soft-deleted.
            foreach ($records as $title => $uuid) {
                $row = (new Query())->from($table)->where(['uuid' => $uuid])->one($this->db);
                if ($row !== false && ($row['title'] !== $title
                    || $row['description'] !== null || $row['updated_at'] !== null
                    || (int) $row['is_deleted'] !== 0)) {
                    throw new \RuntimeException('Seed row has been modified: ' . $name . '/' . $uuid);
                }
            }
            // Existing foreign keys prevent deletion of references used by resident records.
            $this->delete($table, ['uuid' => array_values($records)]);
        }
    }
}
