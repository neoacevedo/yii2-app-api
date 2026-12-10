<?php

declare(strict_types=1);

namespace App\Application\DTO\User;

/**
 * Public projection of a user for the paginated index.
 * Secrets (password hash, auth key, access token) are never exposed.
 */
final class UserListItemDTO
{
    public function __construct(
        public readonly int $id,
        public readonly string $username,
    ) {
    }

    /**
     * @return array{id: int, username: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
        ];
    }
}
