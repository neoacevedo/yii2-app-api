<?php

declare(strict_types=1);

namespace App\Domain\Service;

use DateTimeImmutable;

/**
 * Domain port for time access.
 * Keeps domain/application code deterministic and testable.
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
