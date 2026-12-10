<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Http\Response;

use App\Presentation\Http\Response\ResponseFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The response format rule is pure: it only depends on the parsed `Accept`
 * header, so the default and every tie are decided here, once.
 */
final class ResponseFormatTest extends TestCase
{
    public function testItDefaultsToJsonWithoutAnAcceptHeader(): void
    {
        self::assertSame(ResponseFormat::JSON, ResponseFormat::select([]));
    }

    public function testItDefaultsToJsonWhenTheClientAcceptsAnything(): void
    {
        self::assertSame(ResponseFormat::JSON, ResponseFormat::select(['*/*' => ['q' => 1.0]]));
    }

    public function testItUsesTheCustomDefaultWhenTheClientAcceptsAnything(): void
    {
        self::assertSame(ResponseFormat::XML, ResponseFormat::select(['*/*' => ['q' => 1.0]], ResponseFormat::XML));
    }

    public function testItReturnsNullWhenNothingIsAcceptable(): void
    {
        self::assertNull(ResponseFormat::select(['text/html' => ['q' => 1.0]]));
        self::assertNull(ResponseFormat::select(['application/xml' => ['q' => 0.0]]));
        self::assertNull(ResponseFormat::select(['application/*' => ['q' => 1.0]]));
    }

    /**
     * @param array<string, array<string, mixed>> $acceptableTypes
     */
    #[DataProvider('preferences')]
    public function testItSelectsThePreferredSupportedFormat(array $acceptableTypes, ?string $expected): void
    {
        self::assertSame($expected, ResponseFormat::select($acceptableTypes));
    }

    /**
     * @return array<string, array{array<string, array<string, mixed>>, ?string}>
     */
    public static function preferences(): array
    {
        return [
            'json only' => [['application/json' => []], ResponseFormat::JSON],
            'xml only' => [['application/xml' => []], ResponseFormat::XML],
            'text/xml only' => [['text/xml' => []], ResponseFormat::XML],
            'equal quality falls back to json' => [[
                'application/xml' => ['q' => 1.0],
                'application/json' => ['q' => 1.0],
            ], ResponseFormat::JSON],
            'xml has a higher quality' => [[
                'application/xml' => ['q' => 0.9],
                'application/json' => ['q' => 0.5],
            ], ResponseFormat::XML],
            'json has a higher quality' => [[
                'application/json' => ['q' => 0.9],
                'application/xml' => ['q' => 0.5],
            ], ResponseFormat::JSON],
            'zero quality is ignored' => [[
                'application/xml' => ['q' => 0.0],
                'application/json' => ['q' => 0.5],
            ], ResponseFormat::JSON],
            'zero quality json leaves xml' => [[
                'application/xml' => ['q' => 0.9],
                'application/json' => ['q' => 0.0],
            ], ResponseFormat::XML],
            'two xml variants use the best quality' => [[
                'application/xml' => ['q' => 0.5],
                'text/xml' => ['q' => 0.8],
            ], ResponseFormat::XML],
            'wildcard with an explicit xml' => [[
                '*/*' => ['q' => 1.0],
                'application/xml' => ['q' => 0.9],
            ], ResponseFormat::XML],
            'wildcard with an explicit json' => [[
                '*/*' => ['q' => 1.0],
                'application/json' => ['q' => 0.5],
            ], ResponseFormat::JSON],
            'media types are case insensitive' => [['TEXT/XML' => []], ResponseFormat::XML],
            'unsupported with a wildcard falls back to json' => [[
                'text/html' => ['q' => 1.0],
                '*/*' => ['q' => 0.8],
            ], ResponseFormat::JSON],
            'unsupported only' => [['text/html' => []], null],
            'subtype wildcard is not supported' => [['text/*' => []], null],
        ];
    }
}
