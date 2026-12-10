<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\Auth;

use App\Application\DTO\Auth\RegisterUserCommand;
use App\Application\Port\TokenIssuer;
use App\Application\UseCase\Auth\RegisterUser;
use App\Domain\Entity\User;
use App\Domain\Exception\UserAlreadyExistsException;
use App\Domain\Repository\UserRepository;
use App\Domain\Service\PasswordHasher;
use PHPUnit\Framework\TestCase;

final class RegisterUserTest extends TestCase
{
    public function testItCreatesAUserWithFreshTokens(): void
    {
        $saved = null;
        $repository = $this->repository(null, $saved);
        $useCase = new RegisterUser($repository, $this->hasher(), $this->tokenIssuer());

        $result = ($useCase)(new RegisterUserCommand(username: '  ana  ', password: 'secret123'));

        self::assertSame(102, $result->userId);
        self::assertSame('ana', $result->username);
        self::assertSame('access-2', $result->accessToken);
        self::assertNull($repository->received?->id, 'The use case hands the repository an id-less user.');
        self::assertSame(102, $saved?->id, 'The id is assigned by the repository.');
        self::assertSame('ana', $saved?->username);
        self::assertSame('hashed', $saved?->passwordHash);
        self::assertSame('auth-1', $saved?->authKey);
        self::assertSame('access-2', $saved?->accessToken);
    }

    public function testItRejectsATakenUsername(): void
    {
        $saved = null;
        $useCase = new RegisterUser(
            $this->repository(new User(100, 'admin', 'hash', 'key', 'token'), $saved),
            $this->hasher(),
            $this->tokenIssuer(),
        );

        $this->expectException(UserAlreadyExistsException::class);
        $this->expectExceptionMessage('Username already registered.');

        ($useCase)(new RegisterUserCommand(username: 'admin', password: 'secret123'));
    }

    /**
     * Stubbed repository. `$saved` is an out parameter so the test can inspect
     * what the use case stored.
     *
     * @param-out User|null $saved
     */
    private function repository(?User $found, ?User &$saved): UserRepository
    {
        return new class ($found, $saved) implements UserRepository {
            public ?User $received = null;

            public function __construct(private readonly ?User $found, private ?User &$saved)
            {
            }

            public function findByUsername(string $username): ?User
            {
                return $this->found !== null && $this->found->username === $username ? $this->found : null;
            }

            public function save(User $user): User
            {
                $this->received = $user;
                $this->saved = new User(102, $user->username, $user->passwordHash, $user->authKey, $user->accessToken);

                return $this->saved;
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
                return $plainPassword === $passwordHash;
            }
        };
    }

    private function tokenIssuer(): TokenIssuer
    {
        return new class implements TokenIssuer {
            private int $issued = 0;

            public function issue(): string
            {
                // First call: auth key. Second call: access token.
                return ++$this->issued === 1 ? 'auth-1' : 'access-2';
            }
        };
    }
}
