<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

/**
 * Base exception for application/use-case failures.
 */
class ApplicationException extends RuntimeException
{
}
