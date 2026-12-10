<?php

declare(strict_types=1);

namespace App\Application\UseCase\Auth;

use App\Application\DTO\Auth\AuthResultDTO;
use App\Application\DTO\Auth\RegisterUserCommand;
use App\Application\Port\TokenIssuer;
use App\Domain\Entity\User;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\PasswordHasher;

/**
 * Use case: creates a new user with fresh auth and access tokens.
 */
final class RegisterUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $passwordHasher,
        private readonly TokenIssuer $tokenIssuer,
    ) {
    }

    /**
     * @throws UserAlreadyExistsException when the username is already taken
     */
    public function __invoke(RegisterUserCommand $command): AuthResultDTO
    {
        $username = trim($command->username);

        if ($this->users->findByUsername($username) !== null) {
            throw new UserAlreadyExistsException('Username already registered.');
        }

        $user = $this->users->save(new User(
            id: null,
            username: $username,
            passwordHash: $this->passwordHasher->hash($command->password),
            authKey: $this->tokenIssuer->issue(),
            accessToken: $this->tokenIssuer->issue(),
        ));

        return new AuthResultDTO(
            userId: (int) $user->id,
            username: $user->username,
            accessToken: $user->accessToken,
        );
    }
}
