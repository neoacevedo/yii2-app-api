<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Http\Error;

use App\Presentation\Http\Error\HttpErrorHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use yii\web\HttpException;

final class HttpErrorHandlerTest extends TestCase
{
    /**
     * @return array<string, array{int, string, string}>
     */
    public static function httpStatuses(): array
    {
        return [
            '400' => [400, 'bad_request', 'Bad Request'],
            '401' => [401, 'unauthorized', 'Unauthorized'],
            '403' => [403, 'forbidden', 'Forbidden'],
            '404' => [404, 'not_found', 'Not Found'],
            '405' => [405, 'method_not_allowed', 'Method Not Allowed'],
            '415' => [415, 'unsupported_media_type', 'Unsupported Media Type'],
        ];
    }

    #[DataProvider('httpStatuses')]
    public function testItMapsHttpExceptionStatusToItsFamily(int $status, string $code, string $message): void
    {
        $payload = (new TestableHttpErrorHandler())->convert(new HttpException($status));

        self::assertSame($code, $payload['error']['code']);
        self::assertSame($message, $payload['error']['message']);
    }

    public function testItFallsBackToServerErrorForUnexpectedExceptions(): void
    {
        $payload = (new TestableHttpErrorHandler())->convert(new RuntimeException('boom'));

        self::assertSame('server_error', $payload['error']['code']);
        self::assertSame('Internal Server Error', $payload['error']['message']);
        self::assertArrayNotHasKey('details', $payload['error']);
    }

    public function testDebugModeCanBeDoubledWithoutTouchingTheGlobalConstant(): void
    {
        $handler = new TestableHttpErrorHandler();
        $handler->debugForTests = true;

        $payload = $handler->convert(new HttpException(404, 'missing thing'));

        self::assertSame('missing thing', $payload['error']['message']);
        self::assertSame(HttpException::class, $payload['error']['details']['type']);
    }
}

/**
 * Exposes the protected conversion and decouples the debug flag from YII_DEBUG.
 */
final class TestableHttpErrorHandler extends HttpErrorHandler
{
    public bool $debugForTests = false;

    /**
     * @return array<string, mixed>
     */
    public function convert(Throwable $exception): array
    {
        return $this->convertExceptionToArray($exception);
    }

    protected function isDebug(): bool
    {
        return $this->debugForTests;
    }
}
