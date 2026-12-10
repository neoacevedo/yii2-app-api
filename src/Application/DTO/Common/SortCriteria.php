<?php

declare(strict_types=1);

namespace App\Application\DTO\Common;

/**
 * Ordering requested by the caller, already restricted to domain attributes.
 *
 * Built from `yii\data\Sort` in Presentation (that whitelist is what makes the
 * criteria safe to hand over to the repository).
 */
final class SortCriteria
{
    /**
     * @param array<string, 'asc'|'desc'> $orders  e.g. ['username' => 'asc']
     */
    public function __construct(
        public readonly array $orders = [],
    ) {
    }
}
