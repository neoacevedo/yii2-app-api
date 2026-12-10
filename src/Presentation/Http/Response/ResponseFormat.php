<?php

declare(strict_types=1);

namespace App\Presentation\Http\Response;

/**
 * Pure response-format negotiation.
 *
 * Reacts only to the parsed `Accept` header: JSON is the default, ties also
 * fall back to JSON and unsupported types are ignored. Returns `null` when no
 * acceptable format is supported, so the caller can answer 406.
 */
final class ResponseFormat
{
    public const JSON = 'json';
    public const XML = 'xml';

    /** @var array<string, string> */
    public const SUPPORTED = [
        'application/json' => self::JSON,
        'application/xml' => self::XML,
        'text/xml' => self::XML,
    ];

    /**
     * @param array<string, array<string, mixed>> $acceptableTypes
     *        The map returned by the request, e.g. `['application/xml' => ['q' => 0.9]]`.
     */
    public static function select(array $acceptableTypes, string $default = self::JSON): ?string
    {
        if ($acceptableTypes === []) {
            return $default;
        }

        $jsonQuality = 0.0;
        $xmlQuality = 0.0;
        $acceptsAny = false;

        foreach ($acceptableTypes as $type => $params) {
            $quality = (float) ($params['q'] ?? 1);

            if ($quality <= 0.0) {
                continue;
            }

            $format = self::SUPPORTED[strtolower($type)] ?? null;

            if ($format === self::JSON) {
                $jsonQuality = max($jsonQuality, $quality);
            } elseif ($format === self::XML) {
                $xmlQuality = max($xmlQuality, $quality);
            } elseif (strtolower($type) === '*/*') {
                $acceptsAny = true;
            }
        }

        if ($jsonQuality === 0.0 && $xmlQuality === 0.0) {
            return $acceptsAny ? $default : null;
        }

        // Equal quality always resolves to JSON, as the public contract states.
        return $xmlQuality > $jsonQuality ? self::XML : self::JSON;
    }
}
