<?php

namespace console\modules\generator\controllers;

use console\modules\generator\_gii\model\Generator;
use console\modules\generator\components\ReferenceCrudGenerator;
use console\modules\generator\Module;
use console\modules\generator\components\BaseGenerator;
use console\modules\generator\components\GeneratedFiles;
use RuntimeException;
use Throwable;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/** Generate project models and CRUD scaffolds with Yii Gii. */
class GeneratorController extends Controller
{
    private const FOUNDATION = 'Shared foundation';

    public bool $dryRun = false;
    public bool $force = false;
    public bool $showCode = false;
    public bool $overwriteViews = false;
    public bool $overwrite = false;
    public ?string $tables = null;

    public function options($actionID): array
    {
        $options = parent::options($actionID);
        if ($actionID === 'model-list') {
            return $options;
        }
        if ($actionID === 'base') {
            return [...$options, 'dryRun', 'showCode'];
        }
        if (in_array($actionID, ['crud', 'crud-master', 'crud-transaction'], true)) {
            return [...$options, 'dryRun', 'showCode', 'tables', 'force', 'overwriteViews', 'overwrite'];
        }
        return [...$options, 'dryRun', 'showCode', 'tables', 'force'];
    }

    /** Check the existing project base classes and persistence behaviors. */
    public function actionBase(): int
    {
        return $this->generate(fn (): array => [self::FOUNDATION => (new BaseGenerator())->preview()]);
    }

    /** List logical table names eligible for model generation in the configured database. */
    public function actionModelList(): int
    {
        if (!$this->giiAvailable()) {
            return ExitCode::UNSPECIFIED_ERROR;
        }
        try {
            $tables = $this->modelGenerator()->listTables();
            $this->stdout($tables === [] ? "No eligible tables found.\n" : implode(PHP_EOL, $tables) . PHP_EOL);
            return ExitCode::OK;
        } catch (RuntimeException $exception) {
            $this->stderr($exception->getMessage() . PHP_EOL);
        } catch (Throwable $exception) {
            $this->stderr("Table discovery failed. Check the configured database connection and schema.\n");
        }
        return ExitCode::UNSPECIFIED_ERROR;
    }

    /** Preview or generate the base, extended and query files for one table. */
    public function actionModel(string $table): int
    {
        return $this->runGeneration(null, $table, false);
    }

    /** Preview or generate model files for all eligible tables or an explicit --tables selection. */
    public function actionModelAll(): int
    {
        return $this->runGeneration(null, $this->tables, false);
    }

    /** Preview or generate model files for an optional configured group. */
    public function actionModelGroup(string $group): int
    {
        return $this->runGeneration($group, $this->tables, false);
    }

    /** Preview or create a missing backend search model for one table. */
    public function actionSearch(string $table): int
    {
        return $this->runGeneration(null, $table, true);
    }

    /** Preview or create missing search models for all eligible tables or an explicit --tables selection. */
    public function actionSearchAll(): int
    {
        return $this->runGeneration(null, $this->tables, true);
    }

    /** Preview or create missing search models for an optional configured group. */
    public function actionSearchGroup(string $group): int
    {
        return $this->runGeneration($group, $this->tables, true);
    }

    /** Preview or create backend MVC files for one supported model. */
    public function actionCrud(string $table): int
    {
        return $this->runCrud($table);
    }

    /** Preview or create master CRUD for eligible tables or an explicit --tables selection. */
    public function actionCrudMaster(): int
    {
        return $this->runCrud($this->tables, 'master');
    }

    /** Preview or create transaction-style backend MVC for eligible tables or an explicit --tables selection. */
    public function actionCrudTransaction(): int
    {
        return $this->runCrud($this->tables, 'transaction');
    }

    private function runCrud(?string $selection, string $mode = 'ordinary'): int
    {
        if (!$this->giiAvailable()) {
            return ExitCode::UNSPECIFIED_ERROR;
        }
        if ($this->overwrite || $this->overwriteViews) {
            $this->stderr("Existing application-owned controllers and views must not be overwritten.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        return $this->generate(fn (): array =>
            (new ReferenceCrudGenerator())->renderBackend(
                $this->modelGenerator(),
                $selection,
                $mode,
                fn (string $message) => $this->stderr($message . PHP_EOL)
            )
        );
    }

    private function runGeneration(?string $group, ?string $selection, bool $searchOnly): int
    {
        if (!$this->giiAvailable()) {
            return ExitCode::UNSPECIFIED_ERROR;
        }
        return $this->generate(function () use ($group, $selection, $searchOnly): array {
            $generator = $this->modelGenerator();
            $tables = $generator->selectTables($group, $selection);
            $groups = $generator->renderModels($tables, $searchOnly);
            if (!$searchOnly) {
                foreach ($tables as $table) {
                    if ($generator->persistenceContract($generator->schemaForTable($table)) !== null) {
                        return [self::FOUNDATION => (new BaseGenerator())->preview(), ...$groups];
                    }
                }
            }
            return $groups;
        });
    }

    private function modelGenerator(): Generator
    {
        $config = Module::projectConfig();
        foreach (['modelNamespace', 'searchNamespace', 'controllerNamespace'] as $key) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(?:\\\\[a-zA-Z_][a-zA-Z0-9_]*)*$/D', $config[$key])) {
                throw new RuntimeException("Invalid generator namespace setting $key.");
            }
        }
        return new Generator([
            'modelNamespace' => $config['modelNamespace'],
            'searchNamespace' => $config['searchNamespace'],
            'template' => 'project',
            'templates' => ['project' => dirname(__DIR__) . '/_gii/model/templates'],
            'useSchemaName' => false,
            'useClassConstant' => true,
            'enableI18N' => true,
            'messageCategory' => 'common',
        ]);
    }

    private function generate(callable $render): int
    {
        if (($this->showCode && !$this->dryRun)
            || (!$this->dryRun && (!$this->interactive || !stream_isatty(STDIN) || !stream_isatty(STDOUT)))) {
            $this->stderr("Writes require an interactive terminal. Use --dry-run to preview, with --show-code to print the PHP.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        try {
            $writer = new GeneratedFiles(Yii::getAlias('@base'));
            $plans = [];
            $groups = $render();
            $targets = [];
            $hasOverwrites = false;
            foreach ($groups as $category => $files) {
                if (array_intersect_key($targets, $files) !== []) {
                    throw new RuntimeException('More than one generator output targets the same file.');
                }
                $targets += $files;
                $isCrud = str_starts_with($category, ReferenceCrudGenerator::RESOURCE_PREFIX);
                $canOverwrite = $isCrud || in_array($category, ['Extended models', 'Query classes', 'Search models'], true);
                $plan = $writer->plan($files, $category === 'Base models', $this->force && $canOverwrite);
                $changes = array_filter($plan, static fn (array $item): bool => in_array($item['operation'], ['create', 'replace', 'overwrite'], true));
                $customFiles = [];
                foreach ($plan as $path => $item) {
                    $relative = $writer->relative($path);
                    $hasOverwrites = $hasOverwrites || $item['operation'] === 'overwrite';
                    $operation = match ($item['operation']) {
                        'create' => 'CREATE',
                        'replace' => 'UPDATE',
                        'overwrite' => 'OVERWRITE',
                        default => 'SKIP',
                    };
                    $reason = match ($item['operation']) {
                        'unchanged' => ' (unchanged)',
                        'preserved' => ' (existing file preserved)',
                        default => '',
                    };
                    $this->stdout("[$operation] $relative$reason" . PHP_EOL);
                    if ($this->showCode && $item['operation'] !== 'unchanged') {
                        $this->stdout($item['content'] . PHP_EOL);
                    }
                    if ($item['operation'] === 'preserved') {
                        $customFiles[] = $relative;
                    }
                }
                if ($changes && $customFiles && $isCrud) {
                    $this->stderr("Review compatibility between new CRUD files and existing files: "
                        . implode(', ', $customFiles) . PHP_EOL);
                }
                if ($changes) {
                    $plans[$category] = $changes;
                }
            }
            if ($hasOverwrites) {
                $this->stderr("Force overwrite replaces the listed files. Existing customizations will be lost.\n");
            }
            if ($this->dryRun || !$plans) {
                return ExitCode::OK;
            }
            if (isset($plans['Search models'])) {
                $this->verifySearchDependencies(array_keys($plans['Search models']));
            }
            if (isset($groups[self::FOUNDATION])) {
                $this->verifyFoundation();
            }
            foreach ($plans as $category => $plan) {
                if (!$this->confirm('Write ' . count($plan) . ' files in ' . strtolower($category) . '?', false)) {
                    $this->stderr("Generation cancelled before writing files.\n");
                    return ExitCode::UNSPECIFIED_ERROR;
                }
            }
            if ($plans !== []) {
                $writer->write(array_merge(...array_values($plans)));
            }
            $this->stdout("Generation complete. Review the generated PHP before committing.\n");
            return ExitCode::OK;
        } catch (RuntimeException $exception) {
            $this->stderr($exception->getMessage() . PHP_EOL);
        } catch (Throwable $exception) {
            $this->stderr("Generation failed. Check the database connection, project schema and Gii templates.\n");
        }
        return ExitCode::UNSPECIFIED_ERROR;
    }

    private function giiAvailable(): bool
    {
        if (class_exists(\yii\gii\Generator::class)) {
            return true;
        }
        $this->stderr("Install the project's Composer development dependencies to use Gii.\n");
        return false;
    }

    private function verifyFoundation(): void
    {
        $contract = Module::projectConfig()['persistenceContract'] ?? null;
        if ($contract === null) {
            return;
        }
        if (!is_subclass_of($contract['modelBaseClass'], ActiveRecord::class)
            || !is_subclass_of($contract['queryBaseClass'], ActiveQuery::class)
            || (isset($contract['includeDeletedScope'])
                && !method_exists($contract['queryBaseClass'], $contract['includeDeletedScope']))) {
            throw new RuntimeException('Run generator/base and review the shared persistence classes before generating models.');
        }
    }

    private function verifySearchDependencies(array $files): void
    {
        $namespace = Module::projectConfig()['modelNamespace'];
        foreach ($files as $path) {
            $model = substr(basename($path), 0, -strlen('Search.php'));
            if (!is_subclass_of($namespace . '\\' . $model, ActiveRecord::class)) {
                throw new RuntimeException("Generate and review the $model model before writing the search model.");
            }
        }
    }
}
