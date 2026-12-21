<?php

namespace console\modules\generator\components;

use console\modules\generator\Module;
use console\modules\generator\_gii\crud\Generator as CrudGenerator;
use console\modules\generator\_gii\model\Generator as ModelGenerator;
use RuntimeException;
use Yii;
use yii\db\ActiveRecord;
use yii\db\Schema;
use yii\helpers\Inflector;
use yii\helpers\StringHelper;
use yii\web\Controller;

/** Configure shared Gii templates for the selected backend resources. */
final class ReferenceCrudGenerator
{
    public const RESOURCE_PREFIX = 'Backend CRUD ';

    public function renderBackend(ModelGenerator $models, string $selection, string $mode = 'ordinary'): array
    {
        $config = Module::projectConfig();
        $reference = $mode === 'reference';
        if ($reference && $selection === '') {
            $selection = implode(',', $config['crudTables']);
        }
        $tables = $models->selectTables(null, $selection);
        if ($reference && array_diff($tables, $config['crudTables'])) {
            throw new RuntimeException('Use the reference CRUD generator only for tables with simple editable fields.');
        }

        $resources = [];
        $groups = [];
        $viewRoot = Yii::getAlias($config['viewRoot']);
        foreach ($tables as $table) {
            $model = $models->modelClassForTable($table);
            $name = StringHelper::basename($model);
            if (!is_subclass_of($model, ActiveRecord::class)) {
                throw new RuntimeException("Generate and review the $name model first.");
            }
            $schema = $model::getTableSchema();
            $discovered = $models->schemaForTable($table);
            if ($schema === null || $schema->fullName !== $discovered->fullName || $model::getDb() !== Yii::$app->get($models->db)
                || $model::primaryKey() !== $schema->primaryKey) {
                throw new RuntimeException("Model $name does not use the discovered table and primary key.");
            }
            $contract = $models->persistenceContract($schema);
            $baseController = $contract['controllerBaseClass'] ?? $config['plainControllerClass'] ?? Controller::class;
            $lock = (new $model())->optimisticLock();
            if (($contract !== null && !is_subclass_of($model, $contract['modelBaseClass']))
                || $lock !== ($contract['lockAttribute'] ?? null)
                || (($lock !== null) !== isset($contract['versionField']))) {
                throw new RuntimeException("Model $name has an unsupported persistence or optimistic-lock contract.");
            }
            if ($baseController !== Controller::class && (!is_subclass_of($baseController, Controller::class)
                || !method_exists($baseController, 'checkAccess') || !method_exists($baseController, 'flashSuccess'))) {
                throw new RuntimeException("CRUD base controller $baseController must provide checkAccess() and flashSuccess().");
            }
            if ($lock !== null && !method_exists($baseController, 'requireExpectedVersion')) {
                throw new RuntimeException("CRUD base controller $baseController must validate submitted versions.");
            }
            if ($mode !== 'ordinary' && $contract === null) {
                throw new RuntimeException("Use generator/crud for ordinary table $table.");
            }
            foreach ($schema->primaryKey as $key) {
                $column = $schema->columns[$key];
                if ($column->allowNull || !in_array($column->type, [Schema::TYPE_SMALLINT, Schema::TYPE_INTEGER, Schema::TYPE_BIGINT,
                    Schema::TYPE_TINYINT, Schema::TYPE_STRING, Schema::TYPE_CHAR, Schema::TYPE_TEXT], true)
                    || in_array($key, ['r', 'this', 'GLOBALS', '_GET', '_POST', '_FILES', '_COOKIE', '_REQUEST',
                        '_SERVER', '_ENV', '_SESSION', 'relations'], true)) {
                    throw new RuntimeException("Unsupported CRUD route key $key on $table.");
                }
            }
            $settings = $config['crudResources'][$table] ?? [];
            $internal = array_merge($contract !== null ? $config['internalColumns'] : [], $settings['internalColumns'] ?? []);
            $fields = array_diff_key($schema->columns, array_fill_keys(['id', ...$internal], true));
            if ($reference && (!$fields || array_diff(array_keys($fields), $config['crudFields']))) {
                throw new RuntimeException("Review the editable field configuration for $table.");
            }

            $route = Inflector::camel2id($name);
            if (in_array(strtolower($name), ['exception', 'integrityexception',
                'staleobjectexception', 'conflicthttpexception', 'forbiddenhttpexception', 'notfoundhttpexception',
                'badrequesthttpexception', 'verbfilter', 'response'], true)
                || strcasecmp($name, StringHelper::basename($baseController)) === 0) {
                throw new RuntimeException("Model name $name conflicts with a CRUD controller import.");
            }
            $metadata = $contract !== null ? ($config['crudMetadata'][$name] ?? []) : [];
            $generator = new CrudGenerator([
                'template' => 'project',
                'templates' => ['project' => dirname(__DIR__) . '/_gii/crud/templates'],
                'modelClass' => $model,
                'controllerClass' => $config['controllerNamespace'] . '\\' . $name . 'Controller',
                'searchModelClass' => $models->searchNamespace . '\\' . $name . 'Search',
                'baseControllerClass' => $baseController,
                'viewPath' => "$viewRoot/$route",
                'enableI18N' => true,
                'messageCategory' => 'backend',
                'showAuditFields' => $contract !== null && $mode !== 'transaction',
                'nameAttributes' => $reference ? ($config['crudNameAttributes'] ?? []) : [],
                'gridProfiles' => $reference ? [$name => $config['crudGridColumns']] : [],
                'formClass' => $config['crudFormClass'] ?? 'crud-form',
                'searchTimeZone' => $config['searchTimeZone'] ?? 'UTC',
                'versionField' => $contract['versionField'] ?? null,
                'lockAttribute' => $contract['lockAttribute'] ?? null,
                'internalColumns' => $internal,
                'permission' => $settings['permission'] ?? null,
                'references' => ($settings['references'] ?? []) + ($metadata['references'] ?? [])
                    + ($contract !== null ? ($config['crudReferences'] ?? []) : []),
                'helpers' => $metadata['helpers'] ?? [],
                'fieldInputs' => $metadata['fieldInputs'] ?? [],
                'numericFields' => $metadata['numericFields'] ?? [],
                'fieldHints' => $metadata['fieldHints'] ?? [],
                'defaultOrders' => [$name => $metadata['defaultOrder'] ?? []],
                'disableDelete' => ($metadata['disableDelete'] ?? false) || ($settings['disableDelete'] ?? false),
                'indexWidgetType' => 'grid',
            ]);
            if (!$generator->validate()) {
                throw new RuntimeException(implode(PHP_EOL, $generator->getFirstErrors()));
            }
            if ($contract === null) {
                foreach ($generator->getColumnNames() as $attribute) {
                    if (in_array($schema->columns[$attribute]->type, [Schema::TYPE_JSON, Schema::TYPE_BINARY], true)) {
                        throw new RuntimeException("Exclude $attribute in crudResources or customize its CRUD handling.");
                    }
                }
            }

            if ($generator->dateRangeColumns() !== []) {
                $groups['Search support'] ??= $models->dateRangeSupport();
            }
            $category = self::RESOURCE_PREFIX . $name;
            foreach ($generator->generate() as $file) {
                $resources[$category][$file->path] = $file->content;
            }
        }

        return $groups + $resources;
    }
}
