<?php
return [
    'id' => 'console',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'console\controllers',
    'modules' => [
        'code-generator' => console\modules\generator\Module::class,
    ],
    'controllerMap' => [
        'generator' => [
            'class' => console\modules\generator\controllers\GeneratorController::class,
        ],
        'command-bus' => [
            'class' => trntv\bus\console\BackgroundBusController::class,
        ],
        'message' => [
            'class' => console\controllers\ExtendedMessageController::class
        ],
        'migrate' => [
            'class' => yii\console\controllers\MigrateController::class,
            'migrationPath' => '@common/migrations/db',
            'migrationTable' => '{{%system_db_migration}}'
        ],
        'project-migrate' => [
            'class' => console\controllers\ProjectMigrateController::class,
            'migrationPath' => [
                '@common/migrations/project/db',
                '@common/migrations/project/seed',
            ],
            'migrationTable' => '{{%system_project_migration}}'
        ],
        'project-dummy-migrate' => [
            'class' => console\controllers\ProjectDummyMigrateController::class,
            'migrationPath' => '@common/migrations/project/dummy',
            'migrationTable' => '{{%system_project_dummy_migration}}',
        ],
        'project-rbac-migrate' => [
            'class' => console\controllers\RbacMigrateController::class,
            'migrationPath' => '@common/migrations/project/rbac',
            'migrationTable' => '{{%system_project_rbac_migration}}',
            'templateFile' => '@common/rbac/views/migration.php'
        ],
        'rbac-migrate' => [
            'class' => console\controllers\RbacMigrateController::class,
            'migrationPath' => '@common/migrations/rbac/',
            'migrationTable' => '{{%system_rbac_migration}}',
            'templateFile' => '@common/rbac/views/migration.php'
        ],
    ],
];
