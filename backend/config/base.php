<?php
return [
    'id' => 'backend',
    'basePath' => dirname(__DIR__),
    'params' => [
        'residentExportMaxRows' => 1000,
        'residentExportMaxCells' => 10000,
        'residentExportBatchSize' => 100,
    ],
    'components' => [
        'urlManager' => require __DIR__ . '/_urlManager.php',
        'frontendCache' => require Yii::getAlias('@frontend/config/_cache.php')
    ],
];
