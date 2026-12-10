<?php

declare(strict_types=1);

use yii\console\ErrorHandler;

$common = require __DIR__ . '/common.php';

$config = array_replace_recursive($common, [
    // Register custom console controllers here when needed.
    // 'controllerNamespace' => 'App\\Presentation\\Console\\Controller',
    'components' => [
        'errorHandler' => [
            'class' => ErrorHandler::class,
        ],
    ],
]);

return $config;
