<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Application\UseCase\Health\GetHealthStatus;
use App\Presentation\Http\Response\ApiResponse;
use Yii;

/**
 * Health endpoint.
 *
 * Presentation layer: translates HTTP input/output and delegates to a use case.
 */
final class HealthController extends ApiController
{
    public function __construct(
        $id,
        $module,
        private readonly GetHealthStatus $getHealthStatus,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * GET /health
     *
     * @return array<string, mixed>
     */
    public function actionIndex(): array
    {
        $result = ($this->getHealthStatus)();

        return ApiResponse::success($result->toArray(), [
            'request_id' => Yii::$app->request->getHeaders()->get('X-Request-Id'),
        ]);
    }
}
