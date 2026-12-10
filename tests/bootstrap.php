<?php

declare(strict_types=1);

/*
 * PHPUnit bootstrap.
 *
 * Loads the framework and the project autoloader without starting an
 * application. Tests that need a Yii application must create one explicitly.
 */
$root = dirname(__DIR__);

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'test');

require $root . '/vendor/autoload.php';
require $root . '/vendor/yiisoft/yii2/Yii.php';
