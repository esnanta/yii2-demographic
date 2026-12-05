<?php

namespace tests\console\unit;

use Codeception\Test\Unit;
use console\controllers\ProjectDummyMigrateController;
use Symfony\Component\Process\Process;
use yii\base\Action;
use yii\base\Module;
use yii\console\Exception;

class ProjectDummyMigrateControllerTest extends Unit
{
    public function testConfigurationIsIsolated(): void
    {
        $config = require \Yii::getAlias('@console/config/console.php');
        $map = $config['controllerMap'];
        $dummy = $map['project-dummy-migrate'];
        $this->assertSame(ProjectDummyMigrateController::class, $dummy['class']);
        $this->assertSame('@common/migrations/project/dummy', $dummy['migrationPath']);
        $this->assertDirectoryExists(\Yii::getAlias($dummy['migrationPath']));
        $this->assertSame('{{%system_project_dummy_migration}}', $dummy['migrationTable']);
        $this->assertSame([
            '@common/migrations/project/db',
            '@common/migrations/project/seed',
        ], $map['project-migrate']['migrationPath']);
        foreach ($map as $id => $definition) {
            if ($id !== 'project-dummy-migrate' && isset($definition['migrationTable'])) {
                $this->assertNotSame($dummy['migrationTable'], $definition['migrationTable']);
            }
        }
    }

    public function testUnsafeActionsAndOverridesAreRejected(): void
    {
        $controller = new ProjectDummyMigrateController('dummy', new Module('test'));
        foreach (['up', 'down', 'history', 'new'] as $action) {
            foreach (['migrationPath', 'migrationNamespaces', 'migrationTable', 'db'] as $option) {
                $this->assertNotContains($option, $controller->options($action));
                $this->assertNotContains($option, $controller->optionAliases());
            }
        }
        foreach (['fresh', 'mark', 'redo', 'to', 'create'] as $action) {
            try {
                $controller->beforeAction(new Action($action, $controller));
                $this->fail('Unsafe action was not rejected: ' . $action);
            } catch (Exception $exception) {
                $this->assertStringContainsString('Only up, down, history and new', $exception->getMessage());
            }
        }
    }

    public function testProductionGuardRejectsBeforeDatabaseAccess(): void
    {
        $script = <<<'PHP'
define('YII_ENV', 'prod');
require 'vendor/autoload.php';
require 'vendor/yiisoft/yii2/Yii.php';
Yii::setAlias('@console', getcwd() . '/console');
// Bootstrap the real console route without loading environment or database configuration.
$app = new yii\console\Application(require 'console/config/console.php');
if ($app->has('db')) {
    fwrite(STDERR, "The production guard test must not configure a database.\n");
    exit(3);
}
foreach (['up', 'down', 'history', 'new', 'fresh'] as $id) {
    try {
        $app->runAction('project-dummy-migrate/' . $id);
        fwrite(STDERR, "Production action was not rejected: $id\n");
        exit(1);
    } catch (yii\console\Exception $exception) {
        if (!str_contains($exception->getMessage(), 'only in dev or test')) {
            fwrite(STDERR, $exception->getMessage() . "\n");
            exit(2);
        }
    }
}
PHP;
        $process = new Process([PHP_BINARY, '-r', $script], \Yii::getAlias('@base'));
        $process->run();
        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput() . $process->getOutput());
    }
}
