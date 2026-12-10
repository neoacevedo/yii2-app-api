<?php

declare(strict_types=1);

namespace App\Presentation\Http\Response;

/**
 * Small helper to standardize API JSON payloads.
 */
final class ApiResponse
{
    /**
     * @param array<string, mixed>|list<mixed>|null $data
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    public static function success(mixed $data = null, array $meta = []): array
    {
        $payload = [
            'success' => true,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $details
     * @return array<string, mixed>
     */
    public static function error(string $message, string $code = 'error', ?int $status = null, array $details = []): array
    {
        $payload = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'status' => $status
            ],
        ];

        if ($details !== []) {
            $payload['error']['details'] = $details;
        }

        return $payload;
    }
}
