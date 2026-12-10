<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\Health;

use App\Application\UseCase\Health\GetHealthStatus;
use App\Domain\Service\Clock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class GetHealthStatusTest extends TestCase
{
    public function testItReturnsHealthStatusDto(): void
    {
        $clock = new class implements Clock {
            public function now(): DateTimeImmutable
            {
                return new DateTimeImmutable('2026-01-01T12:00:00+00:00');
            }
        };

        $useCase = new GetHealthStatus(
            clock: $clock,
            serviceName: 'yii2-app-api',
            environment: 'test',
        );

        $result = $useCase();

        self::assertSame('ok', $result->status);
        self::assertSame('yii2-app-api', $result->service);
        self::assertSame('2026-01-01T12:00:00+00:00', $result->timestamp);
        self::assertSame('test', $result->environment);
        self::assertSame([
            'status' => 'ok',
            'service' => 'yii2-app-api',
            'timestamp' => '2026-01-01T12:00:00+00:00',
            'environment' => 'test',
        ], $result->toArray());
    }
}
