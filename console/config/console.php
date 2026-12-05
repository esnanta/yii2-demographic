<?php
return [
    'id' => 'console',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'console\controllers',
    'controllerMap' => [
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
        'project-experimental-migrate' => [
            'class' => console\controllers\ProjectExperimentalMigrateController::class,
            'migrationPath' => '@common/migrations/project/experimental',
            'migrationTable' => '{{%system_project_experimental_migration}}',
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
