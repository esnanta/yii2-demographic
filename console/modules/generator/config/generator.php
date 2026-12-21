<?php

return [
    'modelNamespace' => 'common\\models',
    'searchNamespace' => 'backend\\models\\search',
    'controllerNamespace' => 'backend\\controllers',
    'viewRoot' => '@backend/views',
    'plainControllerClass' => \common\base\BaseController::class,
    'persistenceContract' => require __DIR__ . '/project-persistance.php',
    'crudResources' => [],
    'excludedTables' => [
        'user', 'user_profile', 'user_token',
        'article', 'article_category', 'article_attachment', 'page',
        'file_storage_item', 'key_storage_item', 'timeline_event', 'i18n_message', 'i18n_source_message',
        'widget_menu', 'widget_text', 'widget_carousel', 'widget_carousel_item',
        'migration', 'session', 'cache', 'queue',
        'rbac_auth_item', 'rbac_auth_item_child', 'rbac_auth_assignment', 'rbac_auth_rule',
        'system_db_migration', 'system_rbac_migration', 'system_project_migration',
        'system_project_rbac_migration', 'system_project_dummy_migration',
    ],
    'modelGroups' => [],
    'internalColumns' => [
        'created_at', 'created_by', 'updated_at', 'updated_by',
        'is_deleted', 'deleted_at', 'deleted_by', 'verlock', 'uuid',
    ],
    'additionalRelationModels' => ['User'],
    'stringPrimaryKeys' => [],
    'crudNameAttributes' => ['title'],
    'crudReferences' => [],
    'crudFormClass' => 'crud-form',
    'searchTimeZone' => 'Asia/Jakarta',
];
