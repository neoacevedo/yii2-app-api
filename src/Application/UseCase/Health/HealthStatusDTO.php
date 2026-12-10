<?php

declare(strict_types=1);

namespace App\Application\UseCase\Health;

/**
 * Data Transfer Object carrying the health check result.
 */
final class HealthStatusDTO
{
    public function __construct(
        public readonly string $status,
        public readonly string $service,
        public readonly string $timestamp,
        public readonly string $environment,
    ) {
    }

    /**
     * @return array{status: string, service: string, timestamp: string, environment: string}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'service' => $this->service,
            'timestamp' => $this->timestamp,
            'environment' => $this->environment,
        ];
    }
}
