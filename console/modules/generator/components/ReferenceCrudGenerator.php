<?php

namespace console\modules\generator\components;

use common\base\BaseActiveRecord;
use common\base\BaseController;
use console\modules\generator\Module;
use console\modules\generator\_gii\crud\Generator as CrudGenerator;
use console\modules\generator\_gii\model\Generator as ModelGenerator;
use RuntimeException;
use Yii;
use yii\helpers\Inflector;

/** Configure shared Gii templates for the selected backend resources. */
final class ReferenceCrudGenerator
{
    public const TRANSACTION_PREFIX = 'Transaction CRUD ';

    public function renderBackend(ModelGenerator $models, string $selection, bool $transaction = false): array
    {
        $config = Module::projectConfig();
        $group = $transaction ? $config['crudTransactionGroup'] : $config['crudGroup'];
        $tables = !$transaction && $selection === '' ? $config['crudTables'] : $models->selectTables($group, $selection);
        if (!$transaction && array_diff($tables, $config['crudTables'])) {
            throw new RuntimeException('Use the reference CRUD generator only for tables with simple editable fields.');
        }

        $resources = [];
        $groups = [];
        $backend = Yii::getAlias('@backend');
        foreach ($tables as $table) {
            $name = Inflector::id2camel($table, '_');
            $model = 'common\\models\\' . $name;
            if (!is_subclass_of($model, BaseActiveRecord::class)) {
                throw new RuntimeException("Generate and review the $name model first.");
            }
            $schema = $model::getTableSchema();
            ModelGenerator::assertCompatibleSchema($schema, $table);
            $fields = array_diff_key($schema->columns, array_fill_keys(['id', ...$config['internalColumns']], true));
            if (!$fields || (!$transaction && array_diff(array_keys($fields), $config['crudFields']))) {
                throw new RuntimeException("Review the editable field configuration for $table.");
            }

            $route = Inflector::camel2id($name);
            $metadata = $config['crudMetadata'][$name] ?? [];
            $generator = new CrudGenerator([
                'template' => 'project',
                'templates' => ['project' => dirname(__DIR__) . '/_gii/crud/templates'],
                'modelClass' => $model,
                'controllerClass' => 'backend\\controllers\\' . $name . 'Controller',
                'searchModelClass' => 'backend\\models\\search\\' . $name . 'Search',
                'baseControllerClass' => BaseController::class,
                'viewPath' => "$backend/views/$route",
                'enableI18N' => true,
                'messageCategory' => 'backend',
                'showAuditFields' => !$transaction,
                'nameAttributes' => ['title'],
                'gridProfiles' => $transaction ? $config['transactionGridColumns'] : [$name => $config['crudGridColumns']],
                'formClass' => $config['crudFormClass'] ?? 'crud-form',
                'searchTimeZone' => $config['searchTimeZone'] ?? 'UTC',
                'versionField' => $config['crudVersionField'],
                'references' => ($metadata['references'] ?? []) + ($config['crudReferences'] ?? []),
                'helpers' => $metadata['helpers'] ?? [],
                'fieldInputs' => $metadata['fieldInputs'] ?? [],
                'numericFields' => $metadata['numericFields'] ?? [],
                'fieldHints' => $metadata['fieldHints'] ?? [],
                'defaultOrders' => [$name => $metadata['defaultOrder'] ?? []],
                'disableDelete' => $metadata['disableDelete'] ?? false,
                'indexWidgetType' => 'grid',
            ]);
            if (!$generator->validate()) {
                throw new RuntimeException(implode(PHP_EOL, $generator->getFirstErrors()));
            }

            if ($generator->dateRangeColumns() !== []) {
                $groups['Search support'] ??= ModelGenerator::dateRangeSupport();
            }
            $category = $transaction ? self::TRANSACTION_PREFIX . $name : 'Backend CRUD';
            foreach ($generator->generate() as $file) {
                $resources[$category][$file->path] = $file->content;
            }
        }

        return $groups + $resources;
    }
}
