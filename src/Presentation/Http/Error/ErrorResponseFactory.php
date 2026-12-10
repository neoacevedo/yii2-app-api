<?php

declare(strict_types=1);

namespace App\Presentation\Http\Error;

use App\Presentation\Http\Response\ApiResponse;
use Throwable;

/**
 * Builds the project error envelope.
 *
 * Pure: callers pass every varying input explicitly, including the debug flag.
 */
final class ErrorResponseFactory
{
    /**
     * @return array<string, mixed>
     */
    public function build(Throwable $error, ?int $status, bool $debug): array
    {
        $family = $this->familyFor($status);
        $message = $debug ? $error->getMessage() : $family->publicMessage();
        $details = $debug ? [
            'type' => $error::class,
            'file' => $error->getFile(),
            'line' => $error->getLine(),
            'trace' => explode("\n", $error->getTraceAsString()),
        ] : [];

        return ApiResponse::error($message, $family->value, $status, $details);
    }

    public function familyFor(?int $status): ErrorFamily
    {
        if ($status === null) {
            return ErrorFamily::ServerError;
        }

        return match (true) {
            $status === 400 => ErrorFamily::BadRequest,
            $status === 401 => ErrorFamily::Unauthorized,
            $status === 403 => ErrorFamily::Forbidden,
            $status === 404 => ErrorFamily::NotFound,
            $status === 405 => ErrorFamily::MethodNotAllowed,
            $status === 415 => ErrorFamily::UnsupportedMediaType,
            $status >= 500 && $status <= 599 => ErrorFamily::ServerError,
            $status >= 400 && $status <= 499 => ErrorFamily::BadRequest,
            default => ErrorFamily::ServerError,
        };
    }
}
