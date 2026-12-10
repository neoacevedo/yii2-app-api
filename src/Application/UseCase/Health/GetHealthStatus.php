<?php

declare(strict_types=1);

namespace App\Application\UseCase\Health;

use App\Domain\Service\Clock;

/**
 * Use case: returns the current service health status.
 *
 * This class contains application orchestration only.
 * It depends on domain ports, not on framework or infrastructure details.
 */
final class GetHealthStatus
{
    public function __construct(
        private readonly Clock $clock,
        private readonly string $serviceName = 'yii2-app-api',
        private readonly string $environment = 'prod',
    ) {
    }

    public function __invoke(): HealthStatusDTO
    {
        return new HealthStatusDTO(
            status: 'ok',
            service: $this->serviceName,
            timestamp: $this->clock->now()->format(DATE_ATOM),
            environment: $this->environment,
        );
    }
}
