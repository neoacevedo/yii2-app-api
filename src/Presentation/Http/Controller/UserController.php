<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\DTO\Common\PageRequest;
use App\Application\DTO\Common\PaginatedResult;
use App\Application\DTO\Common\SortCriteria;
use App\Application\UseCase\User\ListUsers;
use Yii;
use yii\data\Pagination;
use yii\data\Sort;
use yii\web\Link;

/**
 * User collection endpoint.
 *
 * Variant with `yii\data\Pagination` and `yii\data\Sort`: both are delivery
 * details, so they are built here and translated into the framework-agnostic
 * `PageRequest` / `SortCriteria` the use case receives.
 */
final class UserController extends ApiController
{
    public function __construct(
        $id,
        $module,
        private readonly ListUsers $listUsers,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * GET /users?page=1&per-page=20&sort=-id
     *
     * Returns the default Yii REST collection shape: `items`, `_links` and
     * `_meta`, plus the `X-Pagination-*` headers.
     *
     * @return array<string, mixed>
     */
    public function actionIndex(): array
    {
        $queryParams = Yii::$app->request->getQueryParams();

        // Sort whitelist: anything outside these attributes never leaves Presentation.
        $sort = new Sort([
            'attributes' => [
                'id',
                'username',
            ],
            'defaultOrder' => ['id' => SORT_DESC],
            'params' => $queryParams,
        ]);

        $pagination = new Pagination([
            'pageParam' => 'page',
            'pageSizeParam' => 'per-page',
            'defaultPageSize' => 20,
            'pageSizeLimit' => [1, 100],
            'params' => $queryParams,
            // Yii's ActiveDataProvider assigns totalCount before reading the page, so it can
            // clamp the request to the real page count. Here the count only exists after the
            // query, so the raw requested page is read first and reported back unchanged.
            'validatePage' => false,
        ]);

        $orders = [];
        foreach ($sort->getAttributeOrders() as $attribute => $direction) {
            $orders[$attribute] = $direction === SORT_DESC ? 'desc' : 'asc';
        }

        $result = ($this->listUsers)(
            new PageRequest(
                page: $pagination->getPage() + 1,
                perPage: $pagination->getPageSize(),
            ),
            new SortCriteria($orders),
        );

        // Links and meta need the total, which only exists after the query.
        $pagination->totalCount = $result->totalCount;

        return $this->serializeCollection($result, $pagination);
    }

    /**
     * Mirrors `yii\rest\Serializer` for collections.
     *
     * @return array{
     *     items: list<array<string, mixed>>,
     *     _links: array<string, array{href: string}>,
     *     _meta: array{totalCount: int, pageCount: int, currentPage: int, perPage: int}
     * }
     */
    private function serializeCollection(PaginatedResult $result, Pagination $pagination): array
    {
        $headers = Yii::$app->response->getHeaders();
        $headers->set('X-Pagination-Total-Count', (string) $pagination->totalCount);
        $headers->set('X-Pagination-Page-Count', (string) $pagination->getPageCount());
        $headers->set('X-Pagination-Current-Page', (string) ($pagination->getPage() + 1));
        $headers->set('X-Pagination-Per-Page', (string) $pagination->getPageSize());

        return [
            'items' => $result->items,
            '_links' => Link::serialize($pagination->getLinks(true)),
            '_meta' => [
                'totalCount' => $pagination->totalCount,
                'pageCount' => $pagination->getPageCount(),
                'currentPage' => $pagination->getPage() + 1,
                'perPage' => $pagination->getPageSize(),
            ],
        ];
    }
}
