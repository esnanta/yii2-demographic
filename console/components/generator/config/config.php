<?php

use common\base\BaseController;
use console\components\generator\_gii\model\Generator as ModelGenerator;
use console\components\generator\_gii\crud\Generator as CrudGenerator;

return [
    'groups' => [
        'master' => ['religion', 'education', 'occupation', 'nationality', 'income', 'disability', 'province', 'regency', 'district', 'village'],
        'transaction' => ['resident', 'family', 'family_member', 'family_card', 'resident_disability', 'marriage', 'deceased'],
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
    ],
];
