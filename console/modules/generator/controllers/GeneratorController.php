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
    public bool $showCode = false;
    public bool $overwriteViews = false;
    public bool $overwrite = false;
    public string $tables = '';

    public function options($actionID): array
    {
        $options = parent::options($actionID);
        if ($actionID === 'model-list') {
            return $options;
        }
        if ($actionID === 'base') {
            return [...$options, 'dryRun', 'showCode'];
        }
        if (in_array($actionID, ['crud', 'crud-reference', 'crud-transaction'], true)) {
            return [...$options, 'dryRun', 'showCode', 'tables', 'overwriteViews', 'overwrite'];
        }
        return [...$options, 'dryRun', 'showCode', 'tables'];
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

    /** Preview or generate model files for a comma-separated --tables selection. */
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

    /** Preview or create missing search models for a comma-separated --tables selection. */
    public function actionSearchAll(): int
    {
        return $this->runGeneration(null, $this->tables, true);
    }

    /** Preview or create missing search models for an optional configured group. */
    public function actionSearchGroup(string $group): int
    {
        return $this->runGeneration($group, $this->tables, true);
    }

    /** Preview or create backend MVC files for a simple reference table. */
    public function actionCrud(string $table): int
    {
        return $this->runCrud($table);
    }

    /** Preview or create backend MVC for all configured simple reference tables. */
    public function actionCrudReference(): int
    {
        return $this->runCrud($this->tables);
    }

    /** Preview or create transaction-style backend MVC for an explicit --tables selection. */
    public function actionCrudTransaction(): int
    {
        return $this->runCrud($this->tables, true);
    }

    private function runCrud(string $selection, bool $transaction = false): int
    {
        if (!$this->giiAvailable()) {
            return ExitCode::UNSPECIFIED_ERROR;
        }
        if ($this->overwrite || $this->overwriteViews) {
            $this->stderr("Existing application-owned controllers and views must not be overwritten.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        return $this->generate(function () use ($selection, $transaction): array {
            $this->verifyFoundation();
            return (new ReferenceCrudGenerator())->renderBackend($this->modelGenerator(), $selection, $transaction);
        });
    }

    private function runGeneration(?string $group, string $selection, bool $searchOnly): int
    {
        if (!$this->giiAvailable()) {
            return ExitCode::UNSPECIFIED_ERROR;
        }
        return $this->generate(function () use ($group, $selection, $searchOnly): array {
            $generator = $this->modelGenerator();
            $tables = $generator->selectTables($group, $selection);
            $groups = $generator->renderModels($tables, $searchOnly);
            return $searchOnly ? $groups : [self::FOUNDATION => (new BaseGenerator())->preview(), ...$groups];
        });
    }

    private function modelGenerator(): Generator
    {
        return new Generator([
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
            foreach ($render() as $category => $files) {
                if (str_starts_with($category, ReferenceCrudGenerator::TRANSACTION_PREFIX)) {
                    $name = substr($category, strlen(ReferenceCrudGenerator::TRANSACTION_PREFIX));
                    $config = Module::projectConfig();
                    $metadata = $config['crudMetadata'][$name] ?? [];
                    $plan = $writer->planTransaction(
                        $files,
                        $this->overwrite,
                        $this->overwriteViews,
                        $metadata['preserveCrud'] ?? false,
                        null,
                    );
                } elseif ($category === 'Backend CRUD' && ($this->overwriteViews || $this->overwrite)) {
                    $viewRoot = Yii::getAlias('@backend/views') . '/';
                    $controllerRoot = Yii::getAlias('@backend/controllers') . '/';
                    $replaceable = array_filter(
                        $files,
                        fn (string $path): bool => str_starts_with($path, $viewRoot)
                            || ($this->overwrite && str_starts_with($path, $controllerRoot)),
                        ARRAY_FILTER_USE_KEY,
                    );
                    $plan = $writer->plan($replaceable, true) + $writer->plan(array_diff_key($files, $replaceable), false);
                } else {
                    $plan = $writer->plan($files, $category === 'Base models');
                }
                foreach ($plan as $path => $item) {
                    $this->stdout("[{$item['operation']}] " . $writer->relative($path) . PHP_EOL);
                    if ($this->showCode && $item['operation'] !== 'unchanged') {
                        $this->stdout($item['content'] . PHP_EOL);
                    }
                }
                $changes = array_filter($plan, static fn (array $item): bool => in_array($item['operation'], ['create', 'replace'], true));
                if ($changes) {
                    $plans[$category] = $changes;
                }
            }
            if ($this->dryRun || !$plans) {
                return ExitCode::OK;
            }
            if (isset($plans['Search models'])) {
                $this->verifyFoundation();
                $this->verifySearchDependencies(array_keys($plans['Search models']));
            }
            foreach ($plans as $category => $plan) {
                if (!$this->confirm('Write ' . count($plan) . ' files in ' . strtolower($category) . '?', false)) {
                    $this->stderr("Generation cancelled before writing files.\n");
                    return ExitCode::UNSPECIFIED_ERROR;
                }
            }
            if (isset($plans[self::FOUNDATION])) {
                $writer->write($plans[self::FOUNDATION]);
                unset($plans[self::FOUNDATION]);
            }
            if ($plans !== []) {
                $this->verifyFoundation();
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
        if (!is_subclass_of(Generator::FOUNDATION, ActiveRecord::class)
            || !is_subclass_of(Generator::QUERY_FOUNDATION, ActiveQuery::class)
            || !method_exists(Generator::QUERY_FOUNDATION, 'withDeleted')) {
            throw new RuntimeException('Run generator/base and review the shared persistence classes before generating models.');
        }
    }

    private function verifySearchDependencies(array $files): void
    {
        foreach ($files as $path) {
            $model = substr(basename($path), 0, -strlen('Search.php'));
            if (!is_subclass_of('common\\models\\' . $model, ActiveRecord::class)
                || !is_subclass_of('common\\models\\query\\' . $model . 'Query', ActiveQuery::class)) {
                throw new RuntimeException("Generate and review the $model model and query before writing the search model.");
            }
        }
    }
}
