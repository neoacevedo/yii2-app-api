<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Raised when authentication fails. The message must never reveal whether
 * the username exists.
 */
final class InvalidCredentialsException extends DomainException
{
}
