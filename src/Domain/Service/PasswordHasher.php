<?php

declare(strict_types=1);

namespace App\Domain\Service;

/**
 * Domain port for credential hashing.
 */
interface PasswordHasher
{
    public function hash(string $plainPassword): string;

    public function verify(string $plainPassword, string $passwordHash): bool;
}
