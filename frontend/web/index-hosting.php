<?php

use yii\web\Application;
use yii\helpers\ArrayHelper;

// Resolve the private checkout from the published web directory.
$root = dirname(__DIR__, 4);
$app = $root . '/repositories/yii2-demographic';

require $app . '/vendor/autoload.php';
require $app . '/common/env.php';
require $app . '/vendor/yiisoft/yii2/Yii.php';
require $app . '/common/config/bootstrap.php';
require $app . '/frontend/config/bootstrap.php';

$config = ArrayHelper::merge(
    require $app . '/common/config/base.php',
    require $app . '/common/config/web.php',
    require $app . '/frontend/config/base.php',
    require $app . '/frontend/config/web.php'
);

// Use the published web root and public URL, not the private checkout.
$baseUrl = rtrim((string) env('FRONTEND_BASE_URL'), '/');
$config['aliases']['@webroot'] = __DIR__;
$config['aliases']['@web'] = $baseUrl;
$config['components']['request']['baseUrl'] = $baseUrl;
$config['components']['request']['scriptUrl'] = $baseUrl . '/index.php';

(new Application($config))->run();
