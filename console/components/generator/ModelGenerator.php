<?php

namespace console\components\generator;

use InvalidArgumentException;
use RuntimeException;
use Yii;
use yii\base\InvalidConfigException;
use yii\helpers\Inflector;
use console\components\generator\_gii\model\Generator;

readonly class ModelGenerator
{
    public function __construct(private array $settings)
    {
    }

    public function listTables(?string $group = null, string $selection = ''): array
    {
        $groups = $this->settings['groups'];
        if ($group !== null && !isset($groups[$group])) {
            throw new InvalidArgumentException('Unknown table group: ' . $group);
        }

        $allowed = $group === null ? array_merge(...array_values($groups)) : $groups[$group];
        $prefix = Yii::$app->db->tablePrefix;
        $tables = array_map(static fn ($table) => $prefix . $table, $allowed);
        if (trim($selection) === '') {
            return $tables;
        }

        $result = [];
        foreach (explode(',', $selection) as $table) {
            $table = trim($table);
            if (!in_array($table, $tables, true) && in_array($table, $allowed, true)) {
                $table = $prefix . $table;
            }
            if (!in_array($table, $tables, true)) {
                throw new InvalidArgumentException('Table is not in the configured group: ' . $table);
            }
            $result[] = $table;
        }
        return array_values(array_unique($result));
    }

    public function modelClass(string $table): string
    {
        $physical = $this->listTables(null, $table)[0];
        $logical = substr($physical, strlen(Yii::$app->db->tablePrefix));
        return 'common\\models\\' . Inflector::id2camel($logical, '_');
    }

    public function validateSchema(string $table): void
    {
        $table = $this->listTables(null, $table)[0];
        Generator::assertCompatibleSchema(Yii::$app->db->getTableSchema($table, true), $table);
    }

    /**
     * @throws InvalidConfigException
     */
    public function previewTable(string $table): array
    {
        $table = $this->listTables(null, $table)[0];
        $config = $this->settings['model'];
        $config['tableName'] = $table;
        $config['allowedTables'] = array_values(array_unique(array_merge(...array_values($this->settings['groups']))));
        $generator = Yii::createObject($config);
        if (!$generator->validate()) {
            throw new RuntimeException(implode('; ', $generator->getFirstErrors()));
        }
        return $generator->generate();
    }
}
