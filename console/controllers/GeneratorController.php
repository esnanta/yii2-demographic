<?php

namespace console\controllers;

use console\components\generator\BaseGenerator;
use console\components\generator\CrudGenerator;
use console\components\generator\ModelGenerator;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use Yii;
use yii\base\Exception;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\gii\CodeFile;
use yii\helpers\FileHelper;
use yii\helpers\StringHelper;

class GeneratorController extends Controller
{
    public bool $dryRun = false;
    public bool $overwrite = false;
    public string $tables = '';
    public string $modelClass = '';
    public string $modelClasses = '';

    private array $settings;

    public function init(): void
    {
        parent::init();
        $this->settings = require __DIR__ . '/../components/generator/config/config.php';
    }

    public function options($actionID): array
    {
        $options = parent::options($actionID);
        if ($actionID === 'base') {
            return array_merge($options, ['dryRun']);
        }
        if (str_starts_with($actionID, 'model')) {
            return array_merge($options, ['dryRun', 'tables']);
        }
        if (str_starts_with($actionID, 'search')) {
            return array_merge($options, ['dryRun', 'tables', 'modelClass']);
        }
        if (str_starts_with($actionID, 'crud')) {
            return array_merge($options, ['dryRun', 'overwrite', 'modelClass', 'modelClasses']);
        }
        return $options;
    }

    /** Create missing shared base classes and behaviors; never overwrite them. */
    public function actionBase(): int
    {
        return $this->execute(fn () => $this->writePreview(
            (new BaseGenerator())->preview(), false, 'Create missing shared foundation files?', true
        ));
    }

    public function actionModelList(): int
    {
        return $this->execute(function () {
            foreach ($this->models()->listTables(null, $this->tables) as $table) {
                $this->stdout($table . PHP_EOL);
            }
            return ExitCode::OK;
        });
    }

    public function actionModel(string $tableName): int
    {
        return $this->generateModels(null, $tableName);
    }

    public function actionModelAll(): int
    {
        return $this->generateModels(null, $this->tables);
    }

    public function actionModelGroup(string $name): int
    {
        return $this->generateModels($name, $this->tables);
    }

    public function actionSearch(): int
    {
        return $this->execute(function () {
            if (trim($this->modelClass) === '') {
                throw new InvalidArgumentException('--modelClass is required.');
            }
            $class = ltrim(trim($this->modelClass), '\\');
            if (!str_contains($class, '\\')) {
                $class = 'common\\models\\' . $class;
            }
            $allowed = array_map([$this->models(), 'modelClass'], $this->models()->listTables());
            if (!in_array($class, $allowed, true)) {
                throw new InvalidArgumentException('Model is not configured: ' . $class);
            }
            return $this->generateSearchModels([$class]);
        });
    }

    public function actionSearchAll(): int
    {
        return $this->execute(fn () => $this->generateSearchModels(
            array_map([$this->models(), 'modelClass'], $this->models()->listTables(null, $this->tables))
        ));
    }

    public function actionSearchGroup(string $name): int
    {
        return $this->execute(fn () => $this->generateSearchModels(
            array_map([$this->models(), 'modelClass'], $this->models()->listTables($name, $this->tables))
        ));
    }

    public function actionCrud(): int
    {
        return $this->execute(function () {
            if (trim($this->modelClass) === '') {
                throw new InvalidArgumentException('--modelClass is required.');
            }
            return $this->writePreview(new CrudGenerator($this->settings)->previewCrud($this->modelClass), $this->overwrite);
        });
    }

    public function actionCrudMaster(): int
    {
        return $this->generateCrudGroup('master');
    }

    public function actionCrudTransaction(): int
    {
        return $this->generateCrudGroup('transaction');
    }

    private function models(): ModelGenerator
    {
        return new ModelGenerator($this->settings);
    }

    private function generateModels(?string $group, string $selection): int
    {
        return $this->execute(function () use ($group, $selection) {
            $generator = $this->models();
            $tables = $generator->listTables($group, $selection);
            // Check every selected schema before writing any foundation or model file.
            foreach ($tables as $table) {
                $generator->validateSchema($table);
            }
            $foundation = (new BaseGenerator())->preview();
            $this->stdout(PHP_EOL . '=== SHARED FOUNDATION ===' . PHP_EOL);
            $result = $this->writePreview($foundation, false, 'Create missing shared foundation files?', true);
            if ($result !== ExitCode::OK) {
                return $result;
            }
            foreach ($foundation as $file) {
                clearstatcache(true, $file->path);
                BaseGenerator::assertSafeTarget($file->path);
                if (!is_file($file->path)) {
                    $this->stdout("[blocked: shared foundation is missing] " . $file->path . PHP_EOL);
                    $this->stdout("Model and search generation require the shared foundation. Run without dryRun and approve its creation." . PHP_EOL);
                    return $this->dryRun ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
                }
            }
            $classes = array_map([$generator, 'modelClass'], $tables);
            $root = str_replace('\\', '/', Yii::getAlias('@common/models'));
            $groups = [
                'Base models' => [],
                'Extended models' => [],
                'Query models' => [],
            ];
            foreach ($tables as $table) {
                foreach ($generator->previewTable($table) as $file) {
                    $directory = str_replace('\\', '/', dirname($file->path));
                    $category = match ($directory) {
                        $root . '/base' => 'Base models',
                        $root => 'Extended models',
                        $root . '/query' => 'Query models',
                        default => throw new RuntimeException('Unexpected model path: ' . $file->path),
                    };
                    $groups[$category][] = $file;
                }
            }

            foreach ($groups as $category => $files) {
                $this->stdout(PHP_EOL . '=== ' . strtoupper($category) . ' ===' . PHP_EOL);
                if ($category !== 'Base models') {
                    foreach ($classes as $class) {
                        $name = StringHelper::basename($class);
                        $path = $category === 'Extended models'
                            ? $root . '/' . $name . '.php'
                            : $root . '/query/' . $name . 'Query.php';
                        if (file_exists($path) || is_link($path)) {
                            $this->stdout('[preserved] ' . $path . PHP_EOL);
                        }
                    }
                }
                $result = $this->writePreview($files, $category === 'Base models', 'Generate ' . strtolower($category) . '?');
                if ($result !== ExitCode::OK) {
                    return $result;
                }
            }

            return $this->generateSearchModels($classes);
        });
    }

    /** Search scaffolding is application-owned: existing files are never replaced here. */
    private function generateSearchModels(array $classes): int
    {
        $this->stdout(PHP_EOL . '=== SEARCH MODELS ===' . PHP_EOL);
        $generator = new CrudGenerator($this->settings);
        $files = [];
        $blocked = false;
        foreach ($classes as $class) {
            $name = StringHelper::basename($class);
            $path = Yii::getAlias('@backend/models/search/' . $name . 'Search.php');
            if (file_exists($path) || is_link($path)) {
                $this->stdout('[preserved] ' . $path . PHP_EOL);
                continue;
            }
            $root = Yii::getAlias('@common/models');
            if (!is_file($root . '/' . $name . '.php')
                || !is_file($root . '/base/' . $name . '.php')
                || !is_file($root . '/query/' . $name . 'Query.php')) {
                $this->stdout('[blocked: generate base, extended and query first] ' . $path . PHP_EOL);
                $blocked = true;
                continue;
            }
            array_push($files, ...$generator->previewCrud($class, true));
        }
        $result = $this->writePreview($files, false, 'Create missing search models?');
        return $blocked && !$this->dryRun ? ExitCode::UNSPECIFIED_ERROR : $result;
    }

    private function generateCrudGroup(string $group): int
    {
        return $this->execute(function () use ($group) {
            $models = $this->models();
            $allowed = array_map([$models, 'modelClass'], $models->listTables($group));
            $classes = trim($this->modelClasses) === '' ? $allowed : array_map(
                static function ($name) {
                    $name = ltrim(trim($name), '\\');
                    return str_contains($name, '\\') ? $name : 'common\\models\\' . $name;
                },
                explode(',', $this->modelClasses)
            );
            $generator = new CrudGenerator($this->settings);
            $files = [];
            foreach (array_unique($classes) as $class) {
                if (!in_array($class, $allowed, true)) {
                    throw new InvalidArgumentException('Model is not in the configured group: ' . $class);
                }
                array_push($files, ...$generator->previewCrud($class));
            }
            return $this->writePreview($files, $this->overwrite);
        });
    }

    private function execute(callable $operation): int
    {
        try {
            if (!class_exists(CodeFile::class)) {
                throw new RuntimeException('Yii2 Gii is required. Install development Composer dependencies.');
            }
            return $operation();
        } catch (Throwable $e) {
            $this->stderr('ERROR: ' . $e->getMessage() . PHP_EOL);
            return ExitCode::UNSPECIFIED_ERROR;
        }
    }

    /**
     * @throws Exception
     */
    private function writePreview(array $files, bool $overwrite = false, string $confirmation = 'Continue with generation?', bool $foundation = false): int
    {
        $searchPath = str_replace('\\', '/', Yii::getAlias('@backend/models/search'));
        $changes = [];
        $counts = ['created' => 0, 'overwritten' => 0, 'skipped' => 0, 'unchanged' => 0];
        if ($foundation) {
            $counts['preserved'] = 0;
        }
        foreach ($files as $file) {
            $path = $file->path;
            $exists = file_exists($path) || is_link($path);
            $canOverwrite = !$foundation && $overwrite && str_replace('\\', '/', dirname($path)) !== $searchPath;
            if ($exists && (is_link($path) || !is_file($path))) {
                $status = 'skipped';
            } elseif ($exists && file_get_contents($path) === $file->content) {
                $status = 'unchanged';
            } elseif ($exists && !$canOverwrite) {
                $status = $foundation ? 'preserved' : 'skipped';
            } else {
                $status = $exists ? 'overwritten' : 'created';
                $changes[] = [$file, $exists, $exists ? hash_file('sha256', $path) : null];
            }
            ++$counts[$status];
            $this->stdout(sprintf("[%s] %s\n", $status, $path));
        }
        foreach ($counts as $status => $count) {
            $this->stdout(sprintf("%s: %d\n", ucfirst($status), $count));
        }
        if ($this->dryRun || !$changes) {
            return ExitCode::OK;
        }
        if (!$this->interactive) {
            throw new RuntimeException('Generation requires interactive confirmation. Use --dryRun=1 to preview without writing.');
        }
        if (!$this->confirm($confirmation, false)) {
            return ExitCode::OK;
        }

        foreach ($changes as [$file, $exists, $hash]) {
            $path = $file->path;
            if ($foundation) {
                BaseGenerator::assertSafeTarget($path);
            }
            if (is_link($path) || ($exists ? !is_file($path) || hash_file('sha256', $path) !== $hash : file_exists($path))) {
                throw new RuntimeException('File changed after preview: ' . $path);
            }
            FileHelper::createDirectory(dirname($path));
            if ($exists) {
                if (file_put_contents($path, $file->content, LOCK_EX) === false) {
                    throw new RuntimeException('Unable to write: ' . $path);
                }
            } else {
                $handle = fopen($path, 'xb');
                if ($handle === false) {
                    throw new RuntimeException('Unable to create: ' . $path);
                }
                try {
                    if (fwrite($handle, $file->content) !== strlen($file->content)) {
                        throw new RuntimeException('Incomplete write: ' . $path);
                    }
                } finally {
                    fclose($handle);
                }
            }
            $this->stdout('Written: ' . $path . PHP_EOL);
        }
        return ExitCode::OK;
    }
}
