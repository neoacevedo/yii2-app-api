<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Service\PasswordHasher;

/**
 * Infrastructure implementation of the domain PasswordHasher port.
 */
final class NativePasswordHasher implements PasswordHasher
{
    public function hash(string $plainPassword): string
    {
        return (string) password_hash($plainPassword, PASSWORD_DEFAULT);
    }

    public function verify(string $plainPassword, string $passwordHash): bool
    {
        return password_verify($plainPassword, $passwordHash);
    }
}
