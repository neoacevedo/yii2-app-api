<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Http\Error;

use App\Presentation\Http\Error\ErrorFamily;
use App\Presentation\Http\Error\ErrorResponseFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ErrorResponseFactoryTest extends TestCase
{
    /**
     * @return array<string, array{?int, ErrorFamily}>
     */
    public static function statuses(): array
    {
        return [
            'no status' => [null, ErrorFamily::ServerError],
            '400' => [400, ErrorFamily::BadRequest],
            '401' => [401, ErrorFamily::Unauthorized],
            '403' => [403, ErrorFamily::Forbidden],
            '404' => [404, ErrorFamily::NotFound],
            '405' => [405, ErrorFamily::MethodNotAllowed],
            '415' => [415, ErrorFamily::UnsupportedMediaType],
            '500' => [500, ErrorFamily::ServerError],
            '599' => [599, ErrorFamily::ServerError],
            'uncatalogued 409' => [409, ErrorFamily::BadRequest],
            'uncatalogued 418' => [418, ErrorFamily::BadRequest],
        ];
    }

    #[DataProvider('statuses')]
    public function testItMapsStatusToFamily(?int $status, ErrorFamily $expected): void
    {
        self::assertSame($expected, (new ErrorResponseFactory())->familyFor($status));
    }

    public function testItBuildsTheProjectErrorEnvelope(): void
    {
        $payload = (new ErrorResponseFactory())->build(new RuntimeException('boom'), 404, false);

        self::assertSame([
            'success' => false,
            'error' => [
                'code' => 'not_found',
                'message' => 'Not Found',
                'status' => 404
            ],
        ], $payload);
    }

    public function testItOmitsDetailsWhenEmpty(): void
    {
        $payload = (new ErrorResponseFactory())->build(new RuntimeException('boom'), 500, false);

        self::assertArrayNotHasKey('details', $payload['error']);
    }

    public function testDevelopmentExposesRealMessageAndTechnicalDetails(): void
    {
        $error = new RuntimeException('boom');

        $payload = (new ErrorResponseFactory())->build($error, 500, true);

        self::assertSame('server_error', $payload['error']['code']);
        self::assertSame('boom', $payload['error']['message']);
        self::assertSame([
            'type' => RuntimeException::class,
            'file' => $error->getFile(),
            'line' => $error->getLine(),
            'trace' => explode("\n", $error->getTraceAsString()),
        ], $payload['error']['details']);
    }

    public function testDevelopmentDoesNotLeakThePublicMessage(): void
    {
        $payload = (new ErrorResponseFactory())->build(new RuntimeException('database down'), 404, true);

        self::assertSame('database down', $payload['error']['message']);
        self::assertSame('not_found', $payload['error']['code']);
        self::assertSame(404, $payload['error']['status']);
        self::assertNotSame('Not Found', $payload['error']['message']);
    }

    public function testTechnicalDetailsContainOnlyDiagnosticKeys(): void
    {
        $payload = (new ErrorResponseFactory())->build(new RuntimeException('boom'), 500, true);

        self::assertSame(
            ['type', 'file', 'line', 'trace'],
            array_keys($payload['error']['details']),
        );

        foreach ($payload['error']['details']['trace'] as $line) {
            self::assertIsString($line);
        }
    }
}
