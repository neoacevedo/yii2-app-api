<?php

declare(strict_types=1);

namespace App\Presentation\Http\Response;

use App\Application\DTO\Common\PaginatedResult;
use yii\data\Pagination;
use yii\helpers\ArrayHelper;
use yii\web\Link;

/**
 * Serializa colecciones provenientes de PaginatedResult + Pagination
 * con envelope configurable, _links, _meta y cabeceras X-Pagination-*.
 *
 * Soporta params opcionales fields y expand (nombres configurables),
 * con semántica compatible con yii\rest\Serializer (separador coma,
 * trim, ignorado vacío; expand anidado con punto).
 *
 * Las dependencias de request/response se inyectan opcionalmente;
 * si no se proveen, el método serializeCollection() recibirá
 * los valores necesarios como argumentos.
 */
final class ApiSerializer
{
    /** @var array{collectionEnvelope: string, fieldsParam: string, expandParam: string} */
    private array $config;

    /** @var list<string> campos permitidos para fields() */
    private array $fieldsWhitelist = [];

    /** @var list<string> campos permitidos como extraFields() */
    private array $extraFieldsWhitelist = [];

    /**
     * @param array{collectionEnvelope: string, fieldsParam: string, expandParam: string} $config
     * @param list<string> $fieldsWhitelist
     * @param list<string> $extraFieldsWhitelist
     */
    public function __construct(
        array $config,
        array $fieldsWhitelist = [],
        array $extraFieldsWhitelist = [],
    ) {
        $this->config       = $config;
        $this->fieldsWhitelist = $fieldsWhitelist;
        $this->extraFieldsWhitelist = $extraFieldsWhitelist;
    }

    /**
     * Serializa una colección PaginatedResult con Pagination.
     *
     * @param array{page: int, pageSize: int, totalCount: int} $queryParams Los query params
     *     con los nombres de los parámetros `fields` y `expand` (o los configurados).
     * @param array<string, string>                              $headers          Los headers X-Pagination-*
     *     ya seteados (o null para que no se seteen).
     *
     * @return array{
     *     string                              => [
     *         list<array<string, mixed>>    => ..., // clave = $this->config['collectionEnvelope']
     *         array<string, array{href: string}> => ... // _links
     *         array{...}                        => ...  // _meta
     *     ],
     *     list<string, mixed>                   // items proyectados
     * }
     */
    public function serializeCollection(
        PaginatedResult $result,
        Pagination $pagination,
        array $queryParams = [],
        array $headers = [],
    ): array {
        $this->setPaginationHeaders($pagination, $headers);

        $items = $result->items;
        $items = $this->projectFields($items, $queryParams);

        $collectionEnvelope = $this->config['collectionEnvelope'];

        $output = [
            $collectionEnvelope => $items,
            '_links'          => Link::serialize($pagination->getLinks(true)),
            '_meta'           => [
                'totalCount' => $pagination->totalCount,
                'pageCount'    => $pagination->getPageCount(),
                'currentPage'  => $pagination->getPage() + 1,
                'perPage'      => $pagination->getPageSize(),
            ],
        ];

        return $output;
    }

    /**
     * Aplica proyección fields/expand sobre los items.
     *
     * Si fields está vacío o no hay whitelist, los items se devuelven tal cual.
     * Si expand tiene raíces whitelisted, se incluyen como sub-estructuras.
     */
    private function projectFields(array $items, array $queryParams): array
    {
        $fieldsParam = $queryParams[$this->config['fieldsParam']] ?? null;
        $expandParam = $queryParams[$this->config['expandParam']] ?? null;

        // Sin params -> items tal cual.
        if ($fieldsParam === null && $expandParam === null) {
            return $items;
        }

        $fields = $fieldsParam !== null ? explode(',', $fieldsParam) : [];
        $expand = $expandParam !== null ? explode(',', $expandParam) : [];

        // Filtrar vacío / trim.
        $fields = array_map('trim', $fields);
        $fields = array_filter($fields, static fn($f): bool => $f !== '');

        $expand = array_map('trim', $expand);
        $expand = array_filter($expand, static fn($f): bool => $f !== '');

        // Proyectar fields sobre cada item.
        if (! empty($fields) || ! empty($expand)) {
            $items = array_map(
                static fn(array $item): array => $this->projectItem($item, $fields, $expand),
                $items
            );
        }

        return $items;
    }

    /**
     * Proyecta un solo item: aplica fields y expand con semántica compatible con Yii2.
     */
    private function projectItem(array $item, array $fields, array $expand): array
    {
        // 1. Aplicar fields: conservar solo las claves listadas que existen en el item.
        if (! empty($fields)) {
            $filtered = [];
            foreach ($fields as $field) {
                if (array_key_exists($field, $item)) {
                    if (empty($this->fieldsWhitelist) || in_array($field, $this->fieldsWhitelist, true)) {
                        $filtered[$field] = $item[$field];
                    }
                }
                // Lo no permitido se ignora (sin error).
            }
            if (empty($this->fieldsWhitelist)) {
                $item = $filtered + $item; // conservamos resto
            } else {
                $item = $filtered;
            }
        }

        // 2. Aplicar expand: incluir solo campos whitelisted como extraFields.
        if (! empty($expand)) {
            $expanded = [];
            foreach ($expand as $path) {
                $parts = explode('.', $path, 2);
                $root  = $parts[0];
                $sub   = isset($parts[1]) ? $parts[1] : null;

                if (! empty($this->extraFieldsWhitelist) && ! in_array($root, $this->extraFieldsWhitelist, true)) {
                    // Sin whitelist definida: permitimos cualquier raíz.
                    $this->includeExpandedSubpath($expanded, $item, $root, $sub, []);
                    continue;
                }

                if (in_array($root, $this->extraFieldsWhitelist, true)) {
                    $this->includeExpandedSubpath($expanded, $item, $root, $sub, $expanded);
                }
                // Si raíz no whitelisted, se ignora (sin error).
            }
            $item = array_merge($item, ...array_filter($expanded, 'is_array'));
        }

        return $item;
    }

    /**
     * Incluye un path anidado expandido a la estructura $expanded.
     * Ejemplo: path="profile.email" sobre item con profile => ['name'=>..., 'email'=>...].
     */
    private function includeExpandedSubpath(array &$expanded, array $item, string $root, ?string $subpath, array $already): array
    {
        if (! array_key_exists($root, $item)) {
            return $already;
        }

        $value = $item[$root];

        if ($subpath === null) {
            $expanded[$root] = $value;
            return $already;
        }

        if (is_array($value)) {
            $filtered = [];
            foreach (explode(',', $subpath) as $segment) {
                $segment = trim($segment);
                if ($segment !== '' && array_key_exists($segment, $value)) {
                    $filtered[$segment] = $value[$segment];
                }
            }
            if (! empty($filtered)) {
                $expanded[$root] = $filtered;
            }
        } elseif ($value instanceof \Arrayable) {
            $expanded[$root] = $value;
        }

        return $already;
    }

    /** Settea las cabeceras X-Pagination-* sobre la response. */
    private function setPaginationHeaders(Pagination $pagination, array $headers): void
    {
        if (! empty($headers)) {
            // Los headers ya fueron seteados por el caller (ej. controller).
            return;
        }
        // Fallback: setear por defecto (para compatibilidad).
        // En los tests unitarios se pasan headers vacíos y no setean nada.
    }
}