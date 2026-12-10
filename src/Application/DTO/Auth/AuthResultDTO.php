<?php

declare(strict_types=1);

namespace App\Application\DTO\Auth;

/**
 * Result of a successful registration or login.
 */
final class AuthResultDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly string $username,
        public readonly string $accessToken,
    ) {
    }

    /**
     * @return array{user: array{id: int, username: string}, access_token: string}
     */
    public function toArray(): array
    {
        return [
            'user' => [
                'id' => $this->userId,
                'username' => $this->username,
            ],
            'access_token' => $this->accessToken,
        ];
    }
}
