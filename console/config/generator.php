<?php

return [
    'modelGroups' => [
        'reference' => [
            'religion', 'education', 'occupation', 'nationality', 'income', 'disability',
            'province', 'regency', 'district', 'village',
        ],
        'transaction' => [
            'resident', 'family', 'family_member', 'resident_disability', 'marriage', 'deceased',
            'resident_move_in', 'resident_move_in_detail', 'resident_move_out',
            'resident_move_out_detail', 'birth',
        ],
    ],
    'internalColumns' => [
        'created_at', 'created_by', 'updated_at', 'updated_by',
        'is_deleted', 'deleted_at', 'deleted_by', 'verlock', 'uuid',
    ],
    'additionalRelationModels' => ['User'],
    'stringPrimaryKeys' => [],
    'crudGroup' => 'reference',
    'crudTransactionGroup' => 'transaction',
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
