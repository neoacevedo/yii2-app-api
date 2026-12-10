<?php

declare(strict_types=1);

namespace App\Application\UseCase\User;

use App\Application\DTO\Common\PageRequest;
use App\Application\DTO\Common\PaginatedResult;
use App\Application\DTO\Common\SortCriteria;
use App\Application\DTO\User\UserListItemDTO;
use App\Domain\Entity\User;
use App\Domain\Repository\UserRepository;

/**
 * Use case: returns a page of users ordered by the requested criteria.
 *
 * Pagination and sorting arrive as plain data: `yii\data\Pagination` and
 * `yii\data\Sort` stay in the presentation layer.
 */
final class ListUsers
{
    public function __construct(
        private readonly UserRepository $users,
    ) {
    }

    public function __invoke(PageRequest $page, SortCriteria $sort): PaginatedResult
    {
        $result = $this->users->findPaginated($page->limit(), $page->offset(), $sort->orders);

        $items = array_map(
            static fn (User $user): array => (new UserListItemDTO(
                id: (int) $user->id,
                username: $user->username,
            ))->toArray(),
            $result['items'],
        );

        return new PaginatedResult(
            items: $items,
            totalCount: $result['total'],
            currentPage: $page->page,
            perPage: $page->limit(),
        );
    }
}
