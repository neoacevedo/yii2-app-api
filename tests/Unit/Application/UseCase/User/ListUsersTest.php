<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase\User;

use App\Application\DTO\Common\PageRequest;
use App\Application\DTO\Common\SortCriteria;
use App\Application\UseCase\User\ListUsers;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepository;
use PHPUnit\Framework\TestCase;

final class ListUsersTest extends TestCase
{
    public function testItTranslatesTheWindowToTheRepositoryAndMapsTheResult(): void
    {
        $repository = new class implements UserRepository {
            /** @var array{int, int, array<string, string>} */
            public array $received = [];

            public function findByUsername(string $username): ?User
            {
                return null;
            }

            public function save(User $user): User
            {
                return $user;
            }

            public function findPaginated(int $limit, int $offset, array $orders = []): array
            {
                $this->received = [$limit, $offset, $orders];

                return [
                    'items' => [
                        new User(100, 'admin', 'hash', 'auth-key', '100-token'),
                        new User(101, 'demo', 'hash', 'auth-key', '101-token'),
                    ],
                    'total' => 21,
                ];
            }
        };

        $result = (new ListUsers($repository))(
            new PageRequest(page: 2, perPage: 5),
            new SortCriteria(orders: ['username' => 'asc']),
        );

        self::assertSame([5, 5, ['username' => 'asc']], $repository->received);
        self::assertSame(21, $result->totalCount);
        self::assertSame(2, $result->currentPage);
        self::assertSame(5, $result->perPage);
        self::assertSame(5, $result->pageCount());
        self::assertSame([
            ['id' => 100, 'username' => 'admin'],
            ['id' => 101, 'username' => 'demo'],
        ], $result->items);
    }

    public function testItReportsAnEmptyPage(): void
    {
        $repository = new class implements UserRepository {
            public function findByUsername(string $username): ?User
            {
                return null;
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

        $result = (new ListUsers($repository))(
            new PageRequest(page: 1, perPage: 20),
            new SortCriteria(),
        );

        self::assertSame([], $result->items);
        self::assertSame(0, $result->totalCount);
        self::assertSame(0, $result->pageCount());
    }
}
