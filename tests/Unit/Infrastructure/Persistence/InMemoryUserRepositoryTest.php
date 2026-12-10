<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Persistence;

use App\Domain\Entity\User;
use App\Infrastructure\Persistence\InMemoryUserRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InMemoryUserRepositoryTest extends TestCase
{
    public function testItSeedsTheFixtureUsers(): void
    {
        $repository = new InMemoryUserRepository();

        $admin = $repository->findByUsername('admin');

        self::assertNotNull($admin);
        self::assertSame(100, $admin->id);
        self::assertSame('admin', $admin->username);
        self::assertSame('100-token', $admin->accessToken);
        self::assertSame('$2y$13$', substr($admin->passwordHash, 0, 7));
        self::assertNull($repository->findByUsername('ghost'));
    }

    /**
     * @return array<string, array{array<string, 'asc'|'desc'>, list<int>}>
     */
    public static function orders(): array
    {
        return [
            'default' => [[], [101, 100]],
            'id asc' => [['id' => 'asc'], [100, 101]],
            'id desc' => [['id' => 'desc'], [101, 100]],
            'username asc' => [['username' => 'asc'], [100, 101]],
            'username desc' => [['username' => 'desc'], [101, 100]],
            'unknown attribute is ignored' => [['password_hash' => 'asc'], [101, 100]],
        ];
    }

    #[DataProvider('orders')]
    public function testItAppliesTheRequestedOrder(array $orders, array $expectedIds): void
    {
        $result = (new InMemoryUserRepository())->findPaginated(10, 0, $orders);

        self::assertSame($expectedIds, array_map(static fn (User $user): int => (int) $user->id, $result['items']));
        self::assertSame(2, $result['total']);
    }

    public function testItWindowsTheCollectionWithoutLosingTheTotal(): void
    {
        $result = (new InMemoryUserRepository())->findPaginated(1, 1, ['id' => 'asc']);

        self::assertCount(1, $result['items']);
        self::assertSame(101, $result['items'][0]->id);
        self::assertSame(2, $result['total']);
    }

    public function testItSavesANewUserWithTheNextId(): void
    {
        $repository = new InMemoryUserRepository();

        $saved = $repository->save(new User(
            id: null,
            username: 'ana',
            passwordHash: 'hashed',
            authKey: 'auth-key',
            accessToken: 'ana-token',
        ));

        self::assertSame(102, $saved->id);
        self::assertSame('ana', $repository->findByUsername('ana')?->username);

        $page = $repository->findPaginated(10, 0, ['id' => 'asc']);
        self::assertSame(3, $page['total']);
        self::assertSame(102, $page['items'][2]->id);
    }

    public function testItReplacesAnExistingUser(): void
    {
        $repository = new InMemoryUserRepository();
        $admin = $repository->findByUsername('admin');
        self::assertNotNull($admin);

        $repository->save(new User(
            id: $admin->id,
            username: $admin->username,
            passwordHash: $admin->passwordHash,
            authKey: $admin->authKey,
            accessToken: 'rotated-token',
        ));

        self::assertSame('rotated-token', $repository->findByUsername('admin')?->accessToken);
        self::assertSame(2, $repository->findPaginated(10, 0)['total']);
    }
}
