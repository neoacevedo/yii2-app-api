<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Presentation\Http\Response\ApiContentNegotiator;
use App\Presentation\Http\Response\ResponseFormat;
use yii\filters\Cors;
use yii\web\Controller;

/**
 * Base controller for API endpoints.
 *
 * Keeps HTTP/framework concerns at the presentation layer.
 */
abstract class ApiController extends Controller
{
    public $enableCsrfValidation = false;

    /**
     * @return array<string, mixed>
     */
    public function behaviors(): array
    {
        return [
            'cors' => [
                'class' => Cors::class,
                // Same defaults as the filter, plus the pagination headers: browser
                // clients can only read response headers listed here.
                'cors' => [
                    'Origin' => ['*'],
                    'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                    'Access-Control-Request-Headers' => ['*'],
                    'Access-Control-Allow-Credentials' => null,
                    'Access-Control-Max-Age' => 86400,
                    'Access-Control-Expose-Headers' => [
                        'X-Pagination-Total-Count',
                        'X-Pagination-Page-Count',
                        'X-Pagination-Current-Page',
                        'X-Pagination-Per-Page',
                    ],
                ],
            ],
            'contentNegotiator' => [
                'class' => ApiContentNegotiator::class,
                // The values are the Response format names, so the pure rule and
                // the framework share the same vocabulary: json, xml.
                'formats' => ResponseFormat::SUPPORTED,
            ],
        ];
    }
}
