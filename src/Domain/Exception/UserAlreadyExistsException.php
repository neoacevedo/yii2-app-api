<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Raised when a registration breaks the uniqueness of the username.
 */
final class UserAlreadyExistsException extends DomainException
{
}
