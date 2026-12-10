<?php

declare(strict_types=1);

namespace App\Application\DTO\Common;

/**
 * Windowed result of a collection read, independent of any delivery format.
 */
final class PaginatedResult
{
    /**
     * @param list<array<string, mixed>> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $totalCount,
        public readonly int $currentPage,
        public readonly int $perPage,
    ) {
    }

    public function pageCount(): int
    {
        return $this->totalCount > 0
            ? (int) ceil($this->totalCount / max(1, $this->perPage))
            : 0;
    }
}
