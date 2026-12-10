<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$params = require __DIR__ . '/params.php';
$container = require __DIR__ . '/container.php';

return [
    'id' => 'yii2-app-api',
    'name' => $params['app.name'],
    'basePath' => $root,
    'runtimePath' => $root . '/runtime',
    'vendorPath' => $root . '/vendor',
    'bootstrap' => [
        'log',
    ],
    'aliases' => [
        '@app' => $root,
        '@App' => $root . '/src',
        '@runtime' => $root . '/runtime',
    ],
    'container' => $container,
    'components' => [
        'log' => [
            'traceLevel' => (int) ($_ENV['YII_TRACE_LEVEL'] ?? $_SERVER['YII_TRACE_LEVEL'] ?? 0),
            'targets' => [
                [
                    'class' => yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                    'logFile' => '@runtime/logs/app.log',
                ],
            ],
        ],
        'cache' => [
            'class' => yii\caching\FileCache::class,
        ],
    ],
    'params' => $params,
];
