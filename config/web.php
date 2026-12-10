<?php

declare(strict_types=1);

use App\Presentation\Http\Controller\AuthController;
use App\Presentation\Http\Controller\HealthController;
use App\Presentation\Http\Controller\UserController;
use App\Presentation\Http\Error\HttpErrorHandler;
use App\Presentation\Http\Request\XmlRequestParser;
use yii\web\JsonParser;
use yii\web\Response;

$common = require __DIR__ . '/common.php';

$env = static fn(string $key, mixed $default = null): mixed => $_ENV[$key] ?? $_SERVER[$key] ?? $default;

$config = array_replace_recursive($common, [
    'controllerNamespace' => 'App\\Presentation\\Http\\Controller',
    'controllerMap' => [
        'health' => HealthController::class,
        'auth' => AuthController::class,
        'user' => UserController::class,
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => (string) $env('APP_COOKIE_VALIDATION_KEY', 'change-me-in-production'),
            'parsers' => [
                'application/json' => JsonParser::class,
                'application/xml' => XmlRequestParser::class,
                'text/xml' => XmlRequestParser::class,
            ],
            'enableCsrfCookie' => false,
            'enableCsrfValidation' => false,
        ],
        'response' => [
            'format' => Response::FORMAT_JSON,
            'charset' => 'UTF-8',
        ],
        'user' => [
            'identityClass' => null,
            'enableSession' => false,
            'loginUrl' => null,
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                'GET health' => 'health/index',
                'POST auth/register' => 'auth/register',
                'POST auth/login' => 'auth/login',
                'GET users' => 'user/index',
                'GET' => 'health/index',
            ],
        ],
        'errorHandler' => [
            'class' => HttpErrorHandler::class,
        ],
    ],
]);

return $config;
