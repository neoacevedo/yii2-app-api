<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Entity\User;
use App\Domain\Repository\UserRepository;

/**
 * In-memory UserRepository seeded with fixture users.
 *
 * Keeps the domain contract honest without a database: reads (login, index)
 * and writes (register) happen against the same collection for the lifetime of
 * the instance, which in PHP is the lifetime of the request.
 */
final class InMemoryUserRepository implements UserRepository
{
    /**
     * Sortable attributes. Anything else in `$orders` is dropped here as well:
     * the `yii\data\Sort` whitelist in Presentation is the first gate, this is
     * the second one.
     *
     * @var list<string>
     */
    private const SORTABLE = ['id', 'username'];

    /** @var array<int, User> indexed by user id */
    private array $users = [];

    /**
     * @param array<string, array{id?: string|int, username: string, password_hash: string, auth_key: string, access_token: string}>|null $records
     *        Storage-shaped records; `null` loads the built-in fixture set.
     */
    public function __construct(?array $records = null)
    {
        foreach ($records ?? self::fixture() as $record) {
            $user = new User(
                id: (int) $record['id'],
                username: (string) $record['username'],
                passwordHash: (string) $record['password_hash'],
                authKey: (string) $record['auth_key'],
                accessToken: (string) $record['access_token'],
            );

            $this->users[$user->id] = $user;
        }
    }

    /**
     * @return array<string, array{id: string, username: string, password_hash: string, auth_key: string, access_token: string}>
     */
    private static function fixture(): array
    {
        /** @var array<string, array{id: string, username: string, password_hash: string, auth_key: string, access_token: string}> $records */
        $records = require __DIR__ . '/Fixture/users.php';

        return $records;
    }

    public function findByUsername(string $username): ?User
    {
        foreach ($this->users as $user) {
            if ($user->username === $username) {
                return $user;
            }
        }

        return null;
    }

    public function save(User $user): User
    {
        if ($user->id === null) {
            $user = new User(
                id: $this->nextId(),
                username: $user->username,
                passwordHash: $user->passwordHash,
                authKey: $user->authKey,
                accessToken: $user->accessToken,
            );
        }

        $this->users[$user->id] = $user;

        return $user;
    }

    public function findPaginated(int $limit, int $offset, array $orders = []): array
    {
        $items = $this->sorted($this->users, $orders);

        return [
            'items' => array_slice($items, max(0, $offset), max(0, $limit)),
            'total' => count($items),
        ];
    }

    /**
     * @param array<int, User> $users
     * @param array<string, 'asc'|'desc'> $orders
     * @return list<User>
     */
    private function sorted(array $users, array $orders): array
    {
        $items = array_values($users);
        $orders = array_intersect_key($orders, array_flip(self::SORTABLE));

        if ($orders === []) {
            // Deterministic default when no criteria arrive.
            $orders = ['id' => 'desc'];
        }

        usort($items, static function (User $a, User $b) use ($orders): int {
            foreach ($orders as $attribute => $direction) {
                $comparison = match ($attribute) {
                    'id' => (int) $a->id <=> (int) $b->id,
                    'username' => strcmp($a->username, $b->username),
                    default => 0,
                };

                if ($comparison !== 0) {
                    return $direction === 'desc' ? -$comparison : $comparison;
                }
            }

            return 0;
        });

        return $items;
    }

    private function nextId(): int
    {
        $ids = array_keys($this->users);

        return $ids === [] ? 1 : max($ids) + 1;
    }
}
