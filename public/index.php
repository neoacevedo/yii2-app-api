<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use yii\web\Application;

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

if (is_file($root . '/.env')) {
    $dotenv = Dotenv::createImmutable($root);
    $dotenv->safeLoad();
}

$env = static fn(string $key, mixed $default = null): mixed => $_ENV[$key] ?? $_SERVER[$key] ?? $default;

defined('YII_DEBUG') or define('YII_DEBUG', filter_var($env('YII_DEBUG', '0'), FILTER_VALIDATE_BOOL));
defined('YII_ENV') or define('YII_ENV', (string) $env('YII_ENV', 'prod'));

require $root . '/vendor/yiisoft/yii2/Yii.php';

$config = require $root . '/config/web.php';

(new Application($config))->run();
