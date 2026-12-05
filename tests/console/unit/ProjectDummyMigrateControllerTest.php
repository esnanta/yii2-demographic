<?php

namespace tests\console\unit;

use Codeception\Test\Unit;
use console\controllers\ProjectDummyMigrateController;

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
}
