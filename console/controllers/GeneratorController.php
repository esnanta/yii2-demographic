<?php

namespace console\controllers;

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
        if (str_starts_with($actionID, 'model')) {
            return array_merge($options, ['dryRun', 'tables']);
        }
        if (str_starts_with($actionID, 'crud')) {
            return array_merge($options, ['dryRun', 'overwrite', 'modelClass', 'modelClasses']);
        }
        return $options;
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

    public function actionCrud(): int
    {
        return $this->execute(function () {
            if (trim($this->modelClass) === '') {
                throw new InvalidArgumentException('--modelClass is required.');
            }
            return $this->writePreview(new CrudGenerator($this->settings)->previewCrud($this->modelClass));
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
            $files = [];
            foreach ($generator->listTables($group, $selection) as $table) {
                array_push($files, ...$generator->previewTable($table));
            }
            return $this->writePreview($files, true);
        });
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
            return $this->writePreview($files);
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
    private function writePreview(array $files, bool $models = false): int
    {
        $basePath = Yii::getAlias('@common/models/base') . DIRECTORY_SEPARATOR;
        $changes = [];
        $counts = ['created' => 0, 'overwritten' => 0, 'skipped' => 0, 'unchanged' => 0];
        foreach ($files as $file) {
            $path = $file->path;
            $exists = file_exists($path) || is_link($path);
            $overwrite = $models ? str_starts_with($path, $basePath) : $this->overwrite;
            if ($exists && (is_link($path) || !is_file($path))) {
                $status = 'skipped';
            } elseif ($exists && file_get_contents($path) === $file->content) {
                $status = 'unchanged';
            } elseif ($exists && !$overwrite) {
                $status = 'skipped';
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
        if ($this->dryRun || !$changes || !$this->confirm('Continue with generation?', false)) {
            return ExitCode::OK;
        }

        foreach ($changes as [$file, $exists, $hash]) {
            $path = $file->path;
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
