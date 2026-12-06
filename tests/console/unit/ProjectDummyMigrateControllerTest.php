<?php

namespace tests\console\unit;

use Codeception\Test\Unit;
use console\controllers\ProjectDummyMigrateController;

class ProjectDummyMigrateControllerTest extends Unit
{
    public function testResetIsExposedOnlyOnDummyController(): void
    {
        $this->assertTrue(method_exists(ProjectDummyMigrateController::class, 'actionReset'));
        $this->assertFalse(class_exists(\console\controllers\DemographicDataController::class));
        $this->assertTrue(method_exists(ProjectDummyMigrateController::class, 'actionUp'));
        $this->assertTrue(method_exists(ProjectDummyMigrateController::class, 'actionDown'));
    }

    public function testNonInteractiveResetIsRejectedBeforeDatabaseAccess(): void
    {
        // Bypass migration controller initialization: this guard must run before any DB access.
        $controller = (new \ReflectionClass(ProjectDummyMigrateController::class))->newInstanceWithoutConstructor();
        $controller->interactive = false;
        $this->assertSame(\yii\console\ExitCode::UNSPECIFIED_ERROR, $controller->actionReset());
    }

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
}
