<?php

declare(strict_types=1);

namespace App\Application\DTO\Auth;

final class RegisterUserCommand
{
    public function __construct(
        public readonly string $username,
        public readonly string $password,
    ) {
    }
}
