<?php

declare(strict_types=1);

use App\Application\Port\TokenIssuer;
use App\Application\UseCase\Auth\LoginUser;
use App\Application\UseCase\Auth\RegisterUser;
use App\Application\UseCase\Health\GetHealthStatus;
use App\Application\UseCase\User\ListUsers;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\Clock;
use App\Domain\Service\PasswordHasher;
use App\Infrastructure\Persistence\InMemoryUserRepository;
use App\Infrastructure\Security\NativePasswordHasher;
use App\Infrastructure\Security\RandomTokenIssuer;
use App\Infrastructure\Service\SystemClock;
use yii\di\Container;

/**
 * Dependency injection container definitions.
 *
 * Bind application/domain ports to infrastructure implementations here.
 * Yii::$container is configured with this map during application bootstrap.
 */
return [
    'definitions' => [
        Clock::class => SystemClock::class,
        PasswordHasher::class => NativePasswordHasher::class,
        TokenIssuer::class => RandomTokenIssuer::class,
        UserRepository::class => InMemoryUserRepository::class,

        RegisterUser::class => static function (Container $container): RegisterUser {
            return new RegisterUser(
                users: $container->get(UserRepository::class),
                passwordHasher: $container->get(PasswordHasher::class),
                tokenIssuer: $container->get(TokenIssuer::class),
            );
        },
        LoginUser::class => static function (Container $container): LoginUser {
            return new LoginUser(
                users: $container->get(UserRepository::class),
                passwordHasher: $container->get(PasswordHasher::class),
            );
        },
        ListUsers::class => static function (Container $container): ListUsers {
            return new ListUsers(
                users: $container->get(UserRepository::class),
            );
        },
        GetHealthStatus::class => static function (Container $container): GetHealthStatus {
            $params = Yii::$app->params;

            return new GetHealthStatus(
                clock: $container->get(Clock::class),
                serviceName: (string) ($params['app.name'] ?? 'yii2-app-api'),
                environment: (string) ($params['app.env'] ?? 'prod'),
            );
        },
    ],
    'singletons' => [],
];
