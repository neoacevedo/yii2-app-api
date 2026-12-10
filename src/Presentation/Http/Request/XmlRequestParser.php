<?php

declare(strict_types=1);

namespace App\Presentation\Http\Request;

use SimpleXMLElement;
use yii\web\BadRequestHttpException;
use yii\web\RequestParserInterface;

/**
 * Parses a flat XML request body into the same params array as the JSON parser.
 *
 * Rules (see spec 002):
 * - the direct children of the single root element are the fields;
 * - attributes, foreign namespaces and nested content are not fields;
 * - duplicated scalar fields are ambiguous and rejected;
 * - DTDs/entities and oversized bodies are rejected before parsing.
 */
final class XmlRequestParser implements RequestParserInterface
{
    public const MAX_BODY_BYTES = 1_048_576;

    /**
     * @param string $rawBody
     * @param string $contentType
     * @return array<string, string>
     * @throws BadRequestHttpException when the body cannot be read safely
     */
    public function parse($rawBody, $contentType): array
    {
        $rawBody = (string) $rawBody;

        if (trim($rawBody) === '') {
            return [];
        }

        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            throw new BadRequestHttpException('The XML request body is too large.');
        }

        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $rawBody) === 1) {
            throw new BadRequestHttpException('The XML request body must not declare a DTD or entities.');
        }

        $previousInternalErrors = libxml_use_internal_errors(true);

        try {
            $root = simplexml_load_string($rawBody, SimpleXMLElement::class, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousInternalErrors);
        }

        if ($root === false) {
            throw new BadRequestHttpException('The XML request body is not well formed.');
        }

        return $this->flatten($root);
    }

    /**
     * @return array<string, string>
     * @throws BadRequestHttpException when a scalar field is repeated
     */
    private function flatten(SimpleXMLElement $root): array
    {
        $fields = [];

        foreach ($root->children() as $child) {
            $name = $child->getName();

            if (array_key_exists($name, $fields)) {
                throw new BadRequestHttpException(
                    sprintf('The XML request body repeats the field "%s".', $name),
                );
            }

            $fields[$name] = $child->count() > 0 ? '' : (string) $child;
        }

        return $fields;
    }
}
