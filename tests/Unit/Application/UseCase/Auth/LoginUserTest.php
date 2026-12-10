<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\Auth;

use App\Application\DTO\Auth\LoginUserCommand;
use App\Application\UseCase\Auth\LoginUser;
use App\Domain\Entity\User;
use App\Domain\Exception\InvalidCredentialsException;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\PasswordHasher;
use PHPUnit\Framework\TestCase;

final class LoginUserTest extends TestCase
{
    public function testItReturnsThePersistedAccessToken(): void
    {
        $useCase = new LoginUser($this->repository($this->user()), $this->hasher());

        $result = ($useCase)(new LoginUserCommand(username: 'admin', password: 'admin'));

        self::assertSame(100, $result->userId);
        self::assertSame('admin', $result->username);
        self::assertSame('100-token', $result->accessToken);
        self::assertSame([
            'user' => ['id' => 100, 'username' => 'admin'],
            'access_token' => '100-token',
        ], $result->toArray());
    }

    public function testItRejectsAnUnknownUsername(): void
    {
        $useCase = new LoginUser($this->repository($this->user()), $this->hasher());

        $this->expectException(InvalidCredentialsException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        ($useCase)(new LoginUserCommand(username: 'ghost', password: 'admin'));
    }

    public function testItRejectsAWrongPassword(): void
    {
        $useCase = new LoginUser($this->repository($this->user()), $this->hasher());

        $this->expectException(InvalidCredentialsException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        ($useCase)(new LoginUserCommand(username: 'admin', password: 'wrong'));
    }

    public function testItIgnoresSurroundingWhitespaceInTheUsername(): void
    {
        $useCase = new LoginUser($this->repository($this->user()), $this->hasher());

        $result = ($useCase)(new LoginUserCommand(username: '  admin  ', password: 'admin'));

        self::assertSame('admin', $result->username);
    }

    private function user(): User
    {
        return new User(
            id: 100,
            username: 'admin',
            passwordHash: 'stored-hash',
            authKey: 'test100key',
            accessToken: '100-token',
        );
    }

    private function repository(User $found): UserRepository
    {
        return new class ($found) implements UserRepository {
            public function __construct(private readonly User $found)
            {
            }

            public function findByUsername(string $username): ?User
            {
                return $username === $this->found->username ? $this->found : null;
            }

            public function save(User $user): User
            {
                return $user;
            }

            public function findPaginated(int $limit, int $offset, array $orders = []): array
            {
                return ['items' => [], 'total' => 0];
            }
        };
    }

    private function hasher(): PasswordHasher
    {
        return new class implements PasswordHasher {
            public function hash(string $plainPassword): string
            {
                return 'hashed';
            }

            public function verify(string $plainPassword, string $passwordHash): bool
            {
                return $plainPassword === 'admin' && $passwordHash === 'stored-hash';
            }
        };
    }
}
