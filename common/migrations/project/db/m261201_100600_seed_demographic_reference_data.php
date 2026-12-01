<?php

use yii\db\Migration;
use yii\db\Query;

class m261201_100600_seed_demographic_reference_data extends Migration
{
    private const TABLES = ['religion', 'education', 'occupation', 'nationality'];

    public function safeUp()
    {
        $createdAt = gmdate('Y-m-d H:i:s');
        foreach (self::TABLES as $name) {
            $table = '{{%' . $name . '}}';
            $rows = [];
            $skipped = 0;
            echo "Seeding {$name}:\n";
            foreach ($this->loadSeed($name) as $record) {
                // Reject UUID collisions rather than claiming ownership of existing rows.
                if ((new Query())->from($table)->where(['uuid' => $record['uuid']])->exists($this->db)) {
                    throw new \RuntimeException('Seed UUID already exists in ' . $name . ': ' . $record['uuid']);
                }
                // Do not silently create duplicates or revive soft-deleted references.
                if ((new Query())->from($table)->where(['title' => $record['title']])->exists($this->db)) {
                    echo '    > Skipped existing title: ' . $record['title'] . PHP_EOL;
                    ++$skipped;
                    continue;
                }
                $rows[] = [$record['title'], null, $createdAt, null, false, $record['uuid']];
            }
            if ($rows !== []) {
                $this->batchInsert($table, ['title', 'description', 'created_at', 'created_by', 'is_deleted', 'uuid'], $rows);
            }
            echo sprintf("    > Inserted: %d; Skipped: %d\n", count($rows), $skipped);
        }
    }

    public function safeDown()
    {
        foreach (array_reverse(self::TABLES) as $name) {
            $table = '{{%' . $name . '}}';
            $records = $this->loadSeed($name);
            // Refuse rollback if seeded references have been edited or soft-deleted.
            foreach ($records as $record) {
                $row = (new Query())->from($table)->where(['uuid' => $record['uuid']])->one($this->db);
                if ($row !== false && ($row['title'] !== $record['title']
                    || $row['description'] !== null || $row['updated_at'] !== null
                    || (int) $row['is_deleted'] !== 0)) {
                    throw new \RuntimeException('Seed row has been modified: ' . $name . '/' . $record['uuid']);
                }
            }
            // Existing foreign keys prevent deletion of references used by resident records.
            $this->delete($table, ['uuid' => array_column($records, 'uuid')]);
        }
    }

    private function loadSeed(string $name): array
    {
        $path = __DIR__ . '/../seed/' . $name . '.json';
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('Unable to read seed file: ' . $path);
        }
        $records = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($records) || !array_is_list($records) || $records === []) {
            throw new \RuntimeException('Invalid seed dataset: ' . $path);
        }

        $titles = [];
        $uuids = [];
        foreach ($records as $record) {
            if (!is_array($record) || !is_string($record['title'] ?? null)
                || trim($record['title']) === '' || mb_strlen($record['title']) > 200
                || !is_string($record['uuid'] ?? null)
                || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $record['uuid'])
                || isset($titles[$record['title']]) || isset($uuids[$record['uuid']])) {
                throw new \RuntimeException('Invalid or duplicate seed record: ' . $path);
            }
            $titles[$record['title']] = true;
            $uuids[$record['uuid']] = true;
        }

        return $records;
    }
}
