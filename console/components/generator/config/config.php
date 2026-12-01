<?php

use common\base\BaseController;
use common\templates\_gii\model\Generator as ModelGenerator;
use common\templates\_gii\crud\Generator as CrudGenerator;

return [
    'groups' => [
        'master' => ['religion', 'education', 'occupation', 'nationality', 'province', 'regency', 'district', 'village'],
        'transaction' => ['resident', 'family', 'family_member', 'family_card'],
    ],
    'model' => [
        'class' => ModelGenerator::class,
        'templates' => ['default' => '@common/templates/_gii/model/templates'],
        'template' => 'default',
    ],
    'crud' => [
        'class' => CrudGenerator::class,
        'templates' => ['default' => '@common/templates/_gii/templates'],
        'template' => 'default',
        'baseControllerClass' => BaseController::class,
        'enableI18N' => true,
        'messageCategory' => 'backend',
        'indexWidgetType' => 'grid',
    ],
];
