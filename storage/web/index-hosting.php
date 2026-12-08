<?php

use yii\web\Application;

// Resolve the private checkout from the published web directory.
$root = dirname(__DIR__, 4);
$app = $root . '/repositories/yii2-demographic';

require $app . '/vendor/autoload.php';
require $app . '/common/env.php';
require $app . '/vendor/yiisoft/yii2/Yii.php';
require $app . '/common/config/bootstrap.php';

$config = require $app . '/storage/config/base.php';

// Use the published web root and public URL, not the private checkout.
$baseUrl = rtrim((string) env('STORAGE_BASE_URL'), '/');
$config['aliases']['@webroot'] = __DIR__;
$config['aliases']['@web'] = $baseUrl;
$config['components']['request']['baseUrl'] = $baseUrl;
$config['components']['request']['scriptUrl'] = $baseUrl . '/index.php';

(new Application($config))->run();
