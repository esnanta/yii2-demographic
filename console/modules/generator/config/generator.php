<?php

return [
    'excludedTables' => [
        'user', 'user_profile', 'user_token',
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
    'crudTables' => ['religion', 'education', 'occupation', 'nationality', 'disability', 'province'],
    'crudFields' => ['title', 'description'],
    'crudGridColumns' => ['title'],
    'transactionGridColumns' => [],
    'crudReferences' => [],
    'crudMetadata' => [
        'Resident' => ['preserveCrud' => true],
        'Family' => ['preserveCrud' => true],
        'FamilyMember' => ['preserveCrud' => true],
        'ResidentDisability' => ['preserveCrud' => true],
        'Marriage' => ['preserveCrud' => true],
        'Deceased' => ['preserveCrud' => true],
        'ResidentMoveIn' => ['disableDelete' => true],
        'ResidentMoveInDetail' => ['preserveCrud' => true, 'disableDelete' => true],
        'ResidentMoveOut' => ['disableDelete' => true],
        'ResidentMoveOutDetail' => ['preserveCrud' => true, 'disableDelete' => true],
        'Birth' => ['disableDelete' => true],
    ],
    'crudVersionField' => 'verlock',
    'crudFormClass' => 'crud-form',
    'searchTimeZone' => 'Asia/Jakarta',
];
