<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\User;

interface UserRepository
{
    public function findByUsername(string $username): ?User;

    /**
     * Inserts or updates the user and returns it with the assigned id.
     */
    public function save(User $user): User;

    /**
     * Ordered, windowed read of the collection.
     *
     * @param array<string, 'asc'|'desc'> $orders  e.g. ['username' => 'asc'].
     *                                               Unknown attributes are ignored by the
     *                                               implementation; an empty list means the
     *                                               repository default order.
     *
     * @return array{items: list<User>, total: int}
     */
    public function findPaginated(int $limit, int $offset, array $orders = []): array;
}
