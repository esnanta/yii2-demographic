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
$config['aliases']['@webroot'] = __DIR__;
$config['aliases']['@web'] = env('STORAGE_BASE_URL');
$config['components']['request']['baseUrl'] = env('STORAGE_BASE_URL');
$config['components']['request']['scriptUrl'] = env('STORAGE_BASE_URL') . '/index.php';

(new Application($config))->run();
