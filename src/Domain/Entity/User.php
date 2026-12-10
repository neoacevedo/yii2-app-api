<?php

declare(strict_types=1);

namespace App\Domain\Entity;

/**
 * User aggregate root.
 *
 * Pure domain object: no framework, no persistence details.
 * `passwordHash`, `authKey` and `accessToken` are already opaque values;
 * producing them is the job of the services behind the application ports.
 */
final class User
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $username,
        public readonly string $passwordHash,
        public readonly string $authKey,
        public readonly string $accessToken,
    ) {
    }
}
