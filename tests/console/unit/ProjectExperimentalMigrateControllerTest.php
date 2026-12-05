<?php

namespace tests\console\unit;

use Codeception\Test\Unit;
use console\controllers\ProjectExperimentalMigrateController;
use Symfony\Component\Process\Process;
use yii\base\Action;
use yii\base\Module;
use yii\console\Exception;

class ProjectExperimentalMigrateControllerTest extends Unit
{
    public function testConfigurationIsIsolated(): void
    {
        $config = require \Yii::getAlias('@console/config/console.php');
        $map = $config['controllerMap'];
        $experimental = $map['project-experimental-migrate'];
        $this->assertSame(ProjectExperimentalMigrateController::class, $experimental['class']);
        $this->assertSame('@common/migrations/project/experimental', $experimental['migrationPath']);
        $this->assertDirectoryExists(\Yii::getAlias($experimental['migrationPath']));
        $this->assertSame('{{%system_project_experimental_migration}}', $experimental['migrationTable']);
        $this->assertSame([
            '@common/migrations/project/db',
            '@common/migrations/project/seed',
        ], $map['project-migrate']['migrationPath']);
        foreach ($map as $id => $definition) {
            if ($id !== 'project-experimental-migrate' && isset($definition['migrationTable'])) {
                $this->assertNotSame($experimental['migrationTable'], $definition['migrationTable']);
            }
        }
    }

    public function testUnsafeActionsAndOverridesAreRejected(): void
    {
        $controller = new ProjectExperimentalMigrateController('experimental', new Module('test'));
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
$controller = new console\controllers\ProjectExperimentalMigrateController('experimental', new yii\base\Module('test'));
foreach (['up', 'down', 'history', 'new', 'fresh'] as $id) {
    try {
        $controller->beforeAction(new yii\base\Action($id, $controller));
        exit(1);
    } catch (yii\console\Exception $exception) {
        if (!str_contains($exception->getMessage(), 'only in dev or test')) {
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
