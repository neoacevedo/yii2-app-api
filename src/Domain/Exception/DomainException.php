<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;

/**
 * Base exception for domain-level invariant violations.
 */
class DomainException extends RuntimeException
{
}
