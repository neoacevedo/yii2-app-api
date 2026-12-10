<?php

declare(strict_types=1);

namespace App\Application\UseCase\Auth;

use App\Application\DTO\Auth\AuthResultDTO;
use App\Application\DTO\Auth\LoginUserCommand;
use App\Domain\Exception\InvalidCredentialsException;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\PasswordHasher;

/**
 * Use case: authenticates a user against its stored credentials.
 *
 * Returns the access token already persisted for the user, so repeated logins
 * stay consistent with the token the client is holding.
 */
final class LoginUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
    ) {
    }

    /**
     * @throws InvalidCredentialsException when the username or the password is wrong
     */
    public function __invoke(LoginUserCommand $command): AuthResultDTO
    {
        $username = trim($command->username);
        $user = $this->users->findByUsername($username);

        if ($user === null || !$this->passwordHasher->verify($command->password, $user->passwordHash)) {
            // Generic message: never reveals whether the username exists.
            throw new InvalidCredentialsException('Invalid credentials.');
        }

        return new AuthResultDTO(
            userId: (int) $user->id,
            username: $user->username,
            accessToken: $user->accessToken,
        );
    }
}
