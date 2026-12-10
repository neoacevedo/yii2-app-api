<?php

declare(strict_types=1);

namespace App\Application\DTO\Common;

/**
 * Framework-agnostic window over a collection.
 *
 * `yii\data\Pagination` lives in Presentation and is translated into this DTO,
 * so the use case never sees a Yii class.
 */
final class PageRequest
{
    public function __construct(
        public readonly int $page = 1,      // 1-based, as the client sees it
        public readonly int $perPage = 20,
    ) {
    }

    public function limit(): int
    {
        return max(1, $this->perPage);
    }

    public function offset(): int
    {
        return max(0, ($this->page - 1) * $this->limit());
    }
}
