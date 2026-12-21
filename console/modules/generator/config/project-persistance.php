<?php

use common\base\BaseActiveRecord;
use common\base\BaseController;
use common\base\BaseQuery;
use yii\db\TableSchema;

return [
    'modelBaseClass' => BaseActiveRecord::class,
    'queryBaseClass' => BaseQuery::class,
    'controllerBaseClass' => BaseController::class,
    'markerColumns' => ['verlock', 'is_deleted'],
    'lockAttribute' => 'verlock',
    'versionField' => 'verlock',
    'includeDeletedScope' => 'withDeleted',
    'foundationFiles' => [
        '@common/behaviors/AuditBehavior.php',
        '@common/behaviors/UuidBehavior.php',
        '@common/base/BaseQuery.php',
        '@common/base/BaseActiveRecord.php',
        '@common/base/BaseController.php',
    ],
    'validateSchema' => static function (TableSchema $schema, string $table, array $config): void {
        $missing = array_diff($config['internalColumns'], array_keys($schema->columns));
        if ($missing) {
            throw new RuntimeException("Missing internal columns on $table.");
        }
        $id = $schema->columns['id'] ?? null;
        $stringKeySize = $config['stringPrimaryKeys'][$table] ?? null;
        $validId = $id && !$id->allowNull && ($stringKeySize !== null
            ? $id->type === 'string' && $id->size === $stringKeySize && !$id->autoIncrement
            : in_array($id->type, ['integer', 'bigint', 'smallint'], true) && $id->autoIncrement);
        if ($schema->primaryKey !== ['id'] || !$validId) {
            throw new RuntimeException("Unexpected primary key contract on $table.");
        }
        $version = $schema->columns['verlock'];
        $deleted = $schema->columns['is_deleted'];
        if (!in_array($version->type, ['integer', 'bigint', 'smallint'], true)
            || $version->allowNull || !in_array($version->defaultValue, [0, '0'], true)
            || !in_array($deleted->type, ['boolean', 'tinyint', 'smallint', 'integer'], true)
            || $deleted->allowNull || !in_array($deleted->defaultValue, [false, 0, '0'], true)) {
            throw new RuntimeException("Invalid verlock or is_deleted contract on $table.");
        }
        if ($schema->columns['created_at']->allowNull) {
            throw new RuntimeException("Expected a non-null created_at on $table.");
        }
        foreach (['created_by', 'updated_at', 'updated_by', 'deleted_at', 'deleted_by'] as $attribute) {
            if (!$schema->columns[$attribute]->allowNull) {
                throw new RuntimeException("Expected nullable $attribute on $table.");
            }
        }
        if ($schema->columns['uuid']->allowNull || $schema->columns['uuid']->size !== 36) {
            throw new RuntimeException("Expected a non-null UUID column on $table.");
        }
    },
];
