<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use App\Presentation\Http\Response\ApiContentNegotiator;
use App\Presentation\Http\Response\ApiSerializer;
use App\Presentation\Http\Response\ResponseFormat;
use yii\filters\Cors;
use yii\web\Controller;

/**
 * Base controller for API endpoints.
 *
 * Keeps HTTP/framework concerns at the presentation layer.
 *
 * Point of extension: $serializer configures collection serialization
 * (collectionEnvelope, fieldsParam, expandParam) style-like
 * yii\rest\Serializer but without inheriting from it.
 */
abstract class ApiController extends Controller
{
    public $enableCsrfValidation = false;

    /**
     * Serializer configuration, configurable per controller.
     *
     * Keys:
     *   - collectionEnvelope: nombre de la clave que envuelve la colección (default: 'items').
     *     Los hijos pueden sobrescribirlo (ej. 'data').
     *   - fieldsParam: nombre del query param 'fields' (default: 'fields').
     *   - expandParam: nombre del query param 'expand' (default: 'expand').
     *
     * Hijos: override esta propiedad (ej. ['collectionEnvelope' => 'data']).
     */
    protected array $serializer = [
        'collectionEnvelope' => 'items',
        'fieldsParam'        => 'fields',
        'expandParam'        => 'expand',
    ];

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

    /**
     * Crea y retorna un ApiSerializer configurado con la config de $this->serializer
     * y la whitelist de fields/extraFields del controlador.
     *
     * Los controladores hijos pueden inyectar sus propias whitelists o dejar las por defecto vacías.
     */
    protected function createSerializer(): ApiSerializer
    {
        // Se definen aquí las whitelist por defecto; los hijos pueden sobrescribirlas
        // o inyectar su propia lista vía override o inyección de dependencias.
        $fieldsWhitelist = $this->serializerFieldsWhitelist();
        $extraFieldsWhitelist = $this->serializerExtraFieldsWhitelist();

        return new ApiSerializer(
            $this->serializer,
            $fieldsWhitelist,
            $extraFieldsWhitelist,
        );
    }

    /**
     * Whitelist de campos para fields(); vacío por defecto (los hijos pueden rellenarlo).
     *
     * @return list<string>
     */
    protected function serializerFieldsWhitelist(): array
    {
        return [];
    }

    /**
     * Whitelist de extraFields(); vacío por defecto.
     *
     * @return list<string>
     */
    protected function serializerExtraFieldsWhitelist(): array
    {
        return [];
    }

    /**
     * Serializa una colección PaginatedResult + Pagination.
     *
     * Delegación a ApiSerializer con la config del controlador.
     * Las cabeceras X-Pagination-* se establecen desde la respuesta actual
     * (mismo comportamiento que antes en UserController::serializeCollection()).
     * Los query params se pasan al serializer para campos/expand.
     *
     * @return array{
     *     string                              => [
     *         list<array<string, mixed>>    => ..., // clave = $this->serializer['collectionEnvelope']
     *         array<string, array{href: string}> => ... // _links
     *         array{...}                        => ...  // _meta
     *     ],
     *     list<string, mixed>                   // items proyectados
     * }
     */
    protected function serializeCollection($result, $pagination): array
    {
        // Settea las cabeceras X-Pagination-* (mismo comportamiento que antes).
        $headers = \Yii::$app->response->getHeaders();
        $headers->set('X-Pagination-Total-Count', (string) $pagination->totalCount);
        $headers->set('X-Pagination-Page-Count', (string) $pagination->getPageCount());
        $headers->set('X-Pagination-Current-Page', (string) ($pagination->getPage() + 1));
        $headers->set('X-Pagination-Per-Page', (string) $pagination->getPageSize());

        $serializer = $this->createSerializer();
        $queryParams = \Yii::$app->request->getQueryParams();
        return $serializer->serializeCollection($result, $pagination, $queryParams);
    }
}
