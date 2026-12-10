<?php

declare(strict_types=1);

namespace App\Infrastructure\Service;

use App\Domain\Service\Clock;
use DateTimeImmutable;

/**
 * Infrastructure implementation of the domain Clock port.
 */
final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }
}
