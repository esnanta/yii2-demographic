<?php
$config = [
    'homeUrl' => Yii::getAlias('@backendUrl'),
    'controllerNamespace' => 'backend\controllers',
    'defaultRoute' => 'site/index',
    'components' => [
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'request' => [
            'cookieValidationKey' => env('BACKEND_COOKIE_VALIDATION_KEY'),
            'baseUrl' => env('BACKEND_BASE_URL'),
        ],
        'user' => [
            'class' => yii\web\User::class,
            'identityClass' => common\models\User::class,
            'loginUrl' => ['sign-in/login'],
            'enableAutoLogin' => true,
            'as afterLogin' => common\behaviors\LoginTimestampBehavior::class,
        ],
    ],
    'container' => [
        'definitions' => [
            yii\widgets\LinkPager::class => [
                'class' => yii\bootstrap4\LinkPager::class,
                'options' => ['class' => 'pagination flex-wrap'],
            ],
        ],
    ],
    'modules' => [
        'content' => [
            'class' => backend\modules\content\Module::class,
        ],
        'widget' => [
            'class' => backend\modules\widget\Module::class,
        ],
        'file' => [
            'class' => backend\modules\file\Module::class,
        ],
        'system' => [
            'class' => backend\modules\system\Module::class,
        ],
        'translation' => [
            'class' => backend\modules\translation\Module::class,
        ],
        'rbac' => [
            'class' => backend\modules\rbac\Module::class,
            'defaultRoute' => 'rbac-auth-item/index',
        ],
    ],
    'as globalAccess' => [
        'class' => common\behaviors\GlobalAccessBehavior::class,
        'rules' => [
            [
                'controllers' => ['sign-in'],
                'allow' => true,
                'roles' => ['?'],
                'actions' => ['login'],
            ],
            [
                'controllers' => ['sign-in'],
                'allow' => true,
                'roles' => ['@'],
                'actions' => ['logout'],
            ],
            [
                'controllers' => ['site'],
                'allow' => true,
                'roles' => ['?', '@'],
                'actions' => ['error'],
            ],
            [
                'controllers' => ['debug/default'],
                'allow' => true,
                'roles' => ['?'],
            ],
            [
                'controllers' => ['user'],
                'allow' => true,
                'roles' => ['administrator'],
            ],
            [
                'controllers' => ['user'],
                'allow' => false,
            ],
            [
                'controllers' => ['site'],
                'actions' => ['index'],
                'allow' => true,
                'roles' => ['resident.index'],
            ],
            [
                'controllers' => ['family'],
                'actions' => ['change-head'],
                'allow' => true,
                'roles' => ['user'],
            ],
            [
                'controllers' => ['family-member'],
                'actions' => ['transfer'],
                'allow' => true,
                'roles' => ['user'],
            ],
            [
                'controllers' => ['marriage'],
                'actions' => ['divorce'],
                'allow' => true,
                'roles' => ['user'],
            ],
            [
                'controllers' => ['regency', 'district', 'village'],
                'actions' => ['reference-options'],
                'allow' => true,
                'roles' => ['user'],
            ],
            [
                'controllers' => ['resident'],
                'actions' => ['download-template', 'import', 'validate-import', 'confirm-import', 'cancel-import', 'export', 'preview-export', 'download-export'],
                'allow' => true,
                'roles' => ['resident.create'],
            ],
            [
                'controllers' => ['resident', 'family', 'family-member'],
                'actions' => ['reference-search'],
                'allow' => true,
                'roles' => ['user'],
            ],
            [
                'controllers' => ['resident-move-in', 'resident-move-out', 'birth'],
                'actions' => ['index', 'view', 'create', 'update'],
                'allow' => true,
                'roles' => ['user'],
            ],
            [
                'controllers' => [
                    'religion', 'education', 'occupation', 'nationality', 'income', 'disability',
                    'province', 'regency', 'district', 'village', 'resident', 'family',
                    'family-member', 'resident-disability', 'marriage', 'deceased',
                ],
                'actions' => ['index', 'view', 'create', 'update', 'delete'],
                'allow' => true,
                'roles' => ['user'],
            ],
            [
                'allow' => true,
                'roles' => ['manager', 'administrator'],
            ],
        ],
    ],
];

if (YII_ENV_DEV) {
    $config['modules']['gii'] = [
        'class' => yii\gii\Module::class,
        'generators' => [
            'demographic-model' => [
                'class' => console\components\generator\_gii\model\Generator::class,
                'templates' => [
                    'default' => Yii::getAlias('@console/components/generator/_gii/model/templates'),
                ],
                'template' => 'default',
            ],
            'crud' => [
                'class' => yii\gii\generators\crud\Generator::class,
                'templates' => [
                    'yii2-starter-kit' => Yii::getAlias('@backend/views/_gii/templates'),
                ],
                'template' => 'yii2-starter-kit',
                'messageCategory' => 'backend',
            ],
        ],
    ];
}

return $config;
