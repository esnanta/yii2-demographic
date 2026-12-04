<?php

use yii\db\Migration;
use yii\db\Query;

class m261201_100700_seed_geographic_reference_data extends Migration
{
    private const SEEDS = [
        'province' => ['Aceh', '49db8a60-b3f2-43c7-8d65-000000000001', null],
        'regency' => ['Lhokseumawe', '49db8a60-b3f2-43c7-8d65-000000000002', 'province_id'],
        'district' => ['Muara Satu', '49db8a60-b3f2-43c7-8d65-000000000003', 'regency_id'],
        'village' => ['Batuphat Barat', '49db8a60-b3f2-43c7-8d65-000000000004', 'district_id'],
    ];

    public function safeUp()
    {
        $parentId = null;
        $createdAt = gmdate('Y-m-d H:i:s');

        foreach (self::SEEDS as $name => [$title, $uuid, $parentColumn]) {
            $table = '{{%' . $name . '}}';
            if ((new Query())->from($table)->where(['uuid' => $uuid])->exists($this->db)) {
                throw new \RuntimeException('Seed UUID already exists in ' . $name . ': ' . $uuid);
            }

            $condition = ['title' => $title];
            if ($parentColumn !== null) {
                $condition[$parentColumn] = $parentId;
            }

            // Resolve existing rows within the correct parent, never by title alone.
            $matches = (new Query())->from($table)->where($condition)->limit(2)->all($this->db);
            if (count($matches) > 1) {
                throw new \RuntimeException('Ambiguous geographic reference: ' . $name . '/' . $title);
            }

            if ($matches !== []) {
                if ((int) $matches[0]['is_deleted'] !== 0) {
                    throw new \RuntimeException('Geographic reference is soft-deleted: ' . $name . '/' . $title);
                }
                $parentId = (int) $matches[0]['id'];
                echo "    > Skipped existing {$name}: {$title} (ID: {$parentId})\n";
                continue;
            }

            $this->insert($table, array_merge($condition, [
                'description' => null,
                'created_at' => $createdAt,
                'created_by' => 1,
                'is_deleted' => false,
                'verlock' => 0,
                'uuid' => $uuid,
            ]));
            $parentId = (int) $this->db->getLastInsertID();
            echo "    > Inserted {$name}: {$title} (ID: {$parentId})\n";
        }
    }

    public function safeDown()
    {
        // Delete child rows first; foreign keys protect references in operational data.
        foreach (array_reverse(self::SEEDS, true) as $name => [$title, $uuid, $parentColumn]) {
            $table = '{{%' . $name . '}}';
            $row = (new Query())->from($table)->where(['uuid' => $uuid])->one($this->db);
            if ($row === false) {
                continue;
            }

            if ($row['title'] !== $title || $row['description'] !== null
                || $row['updated_at'] !== null || (int) $row['is_deleted'] !== 0) {
                throw new \RuntimeException('Seed row has been modified: ' . $name . '/' . $uuid);
            }

            $this->delete($table, ['uuid' => $uuid]);
        }
    }
}
