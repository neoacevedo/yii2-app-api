<?php

declare(strict_types=1);

$env = static fn(string $key, mixed $default = null): mixed => $_ENV[$key] ?? $_SERVER[$key] ?? $default;

return [
    'app.name' => (string) $env('APP_NAME', 'yii2-app-api'),
    'app.env' => (string) $env('APP_ENV', 'prod'),
];
