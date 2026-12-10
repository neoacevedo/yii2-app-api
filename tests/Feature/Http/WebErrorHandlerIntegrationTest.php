<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Presentation\Http\Error\HttpErrorHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use Yii;
use yii\log\Logger;
use yii\web\Application;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class WebErrorHandlerIntegrationTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 3);

        $_SERVER['SCRIPT_FILENAME'] = $root . '/public/index.php';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/health';
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['HTTP_HOST'] = 'localhost';

        $this->app = new Application(require $root . '/config/web.php');
        $this->app->getErrorHandler()->discardExistingOutput = false;

        Yii::getLogger()->messages = [];
    }

    protected function tearDown(): void
    {
        $this->app->getErrorHandler()->unregister();
        Yii::$app = null;
    }

    public function testTheWebConfigurationUsesTheProjectErrorHandler(): void
    {
        self::assertInstanceOf(HttpErrorHandler::class, $this->app->getErrorHandler());
    }

    /**
     * @return array<string, array{Throwable, int, string}>
     */
    public static function failures(): array
    {
        return [
            'not found' => [new NotFoundHttpException('missing thing'), 404, 'not_found'],
            'method not allowed' => [new MethodNotAllowedHttpException('method not allowed'), 405, 'method_not_allowed'],
            'unexpected' => [new RuntimeException('boom'), 500, 'server_error'],
        ];
    }

    #[DataProvider('failures')]
    public function testItRendersTheEnvelopeForHandledFailures(Throwable $exception, int $status, string $code): void
    {
        $output = $this->handle($exception);

        self::assertSame($status, $this->app->getResponse()->statusCode);
        self::assertSame(Response::FORMAT_JSON, $this->app->getResponse()->format);

        $payload = $this->payload($output);

        self::assertSame([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $this->publicMessageFor($code),
                'status' => $status
            ],
        ], $payload);
    }

    public function testTheHealthEndpointKeepsTheSuccessEnvelope(): void
    {
        $payload = $this->app->runAction('health/index');

        self::assertIsArray($payload);
        self::assertTrue($payload['success']);
        self::assertSame('ok', $payload['data']['status']);
    }

    public function testItLogsHandledFailuresWithTheirFullTrace(): void
    {
        $exception = new NotFoundHttpException('missing thing');

        $this->handle($exception);

        $messages = $this->errorMessages();

        self::assertCount(1, $messages);
        self::assertSame('yii\web\HttpException:404', $messages[0][2]);
        self::assertSame($exception, $messages[0][0]);
        self::assertStringContainsString(NotFoundHttpException::class, (string) $messages[0][0]);
        self::assertStringContainsString('#0', (string) $messages[0][0]);
    }

    public function testItLogsUnexpectedFailures(): void
    {
        $exception = new RuntimeException('boom');

        $this->handle($exception);

        $messages = $this->errorMessages();

        self::assertCount(1, $messages);
        self::assertSame(RuntimeException::class, $messages[0][2]);
        self::assertSame($exception, $messages[0][0]);
        self::assertStringContainsString('#0', (string) $messages[0][0]);
    }

    public function testItLogsEvenWhenTheResponseWasAlreadySent(): void
    {
        $this->app->getResponse()->isSent = true;

        $this->handle(new RuntimeException('boom'));

        self::assertCount(1, $this->errorMessages());
        self::assertTrue($this->app->getResponse()->isSent);
    }

    /**
     * @return list<array{0: mixed, 1: int, 2: string, 3: float}>
     */
    private function errorMessages(): array
    {
        return array_values(array_filter(
            Yii::getLogger()->messages,
            static fn(array $message): bool => $message[1] === Logger::LEVEL_ERROR,
        ));
    }

    private function handle(Throwable $exception): string
    {
        ob_start();

        try {
            $this->app->getErrorHandler()->handleException($exception);
        } finally {
            $output = (string) ob_get_clean();
        }

        return $output;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $output): array
    {
        $decoded = json_decode($output, true);

        self::assertIsArray($decoded, 'Expected a JSON response body.');

        return $decoded;
    }

    private function publicMessageFor(string $code): string
    {
        return match ($code) {
            'not_found' => 'Not Found',
            'method_not_allowed' => 'Method Not Allowed',
            default => 'Internal Server Error',
        };
    }
}
