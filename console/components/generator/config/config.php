<?php

use common\base\BaseController;
use console\components\generator\_gii\model\Generator as ModelGenerator;
use console\components\generator\_gii\crud\Generator as CrudGenerator;

return [
    'groups' => [
        'master' => ['religion', 'education', 'occupation', 'nationality', 'income', 'disability', 'province', 'regency', 'district', 'village'],
        'transaction' => ['resident', 'family', 'family_member', 'resident_disability', 'marriage', 'deceased'],
    ],
    'model' => [
        'class' => ModelGenerator::class,
        'templates' => ['default' => '@console/components/generator/_gii/model/templates'],
        'template' => 'default',
    ],
    'crud' => [
        'class' => CrudGenerator::class,
        'templates' => ['default' => '@console/components/generator/_gii/templates'],
        'template' => 'default',
        'baseControllerClass' => BaseController::class,
        'enableI18N' => true,
        'messageCategory' => 'backend',
        'indexWidgetType' => 'grid',
        'helpers' => [
            'sex_code' => 'SexCodeHelper',
            'blood_type' => 'BloodTypeHelper',
            'marital_status' => 'MaritalStatusHelper',
            'life_status' => 'LifeStatusHelper',
            'family_relationship' => 'FamilyRelationshipHelper',
        ],
        'references' => [
            'religion_id' => ['Religion', 'religion', 'title'],
            'education_id' => ['Education', 'education', 'title'],
            'occupation_id' => ['Occupation', 'occupation', 'title'],
            'income_id' => ['Income', 'income', 'title'],
            'nationality_id' => ['Nationality', 'nationality', 'title'],
            'province_id' => ['Province', 'province', 'title'],
            'regency_id' => ['Regency', 'regency', 'title'],
            'district_id' => ['District', 'district', 'title'],
            'village_id' => ['Village', 'village', 'title'],
            'family_id' => ['Family', 'family', 'family_register_number'],
            'resident_id' => ['Resident', 'resident', 'resident_name'],
            'groom_id' => ['Resident', 'groom', 'resident_name'],
            'bride_id' => ['Resident', 'bride', 'resident_name'],
            'disability_id' => ['Disability', 'disability', 'title'],
            'head_id' => ['Resident', 'head', 'resident_name'],
        ],
        'gridProfiles' => [
            'Resident' => ['resident_name', 'identity_number', 'sex_code', 'birth_date', 'marital_status', 'life_status'],
            'Family' => ['family_register_number', 'head_id', 'address', 'village_id'],
            'FamilyMember' => ['family_id', 'resident_id', 'family_relationship', 'start_date', 'end_date'],
            'ResidentDisability' => ['resident_id', 'disability_id'],
            'Marriage' => ['groom_name', 'bride_name', 'marriage_date', 'divorce_date'],
            'Deceased' => ['resident_id', 'death_date', 'burial_date', 'burial_place'],
        ],
        'nameAttributes' => ['title', 'resident_name', 'family_register_number'],
        'numericFields' => ['min_amount', 'max_amount'],
        'fieldHints' => ['max_amount' => 'Leave empty for no upper limit.'],
        'defaultOrders' => [
            'Income' => ['min_amount' => SORT_ASC],
            'Resident' => ['resident_name' => SORT_ASC],
            'Family' => ['family_register_number' => SORT_ASC],
            'FamilyMember' => ['family_id' => SORT_ASC, 'start_date' => SORT_DESC],
            'ResidentDisability' => ['resident_id' => SORT_ASC, 'disability_id' => SORT_ASC],
            'Marriage' => ['marriage_date' => SORT_DESC, 'id' => SORT_DESC],
            'Deceased' => ['death_date' => SORT_DESC, 'id' => SORT_DESC],
        ],
    ],
];
