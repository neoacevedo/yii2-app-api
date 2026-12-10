<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Presentation\Http\Error\HttpErrorHandler;
use PHPUnit\Framework\TestCase;
use Throwable;
use Yii;
use yii\web\Application;
use yii\web\NotFoundHttpException;
use yii\web\Response;

final class ErrorHandlerJsonTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $_SERVER['HTTP_ACCEPT'] = 'text/html';

        $root = dirname(__DIR__, 3);

        $this->app = new Application([
            'id' => 'test-app',
            'basePath' => $root,
            'runtimePath' => $root . '/runtime',
            'aliases' => [
                '@app' => $root,
                '@App' => $root . '/src',
                '@runtime' => $root . '/runtime',
            ],
            'components' => [
                'request' => [
                    'cookieValidationKey' => 'test',
                    'scriptFile' => $root . '/public/index.php',
                    'scriptUrl' => '/index.php',
                    'hostInfo' => 'http://localhost',
                ],
                'response' => [
                    'format' => Response::FORMAT_HTML,
                ],
                'errorHandler' => [
                    'class' => DictionaryTestableHttpErrorHandler::class,
                ],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        $this->app->getErrorHandler()->unregister();
        Yii::$app = null;

        unset($_SERVER['HTTP_ACCEPT']);
    }

    public function testItRendersTheEnvelopeAsJsonEvenWhenHtmlWasRequested(): void
    {
        $response = $this->app->getResponse();

        $output = $this->render(new NotFoundHttpException('missing thing'));

        self::assertSame(404, $response->statusCode);
        self::assertSame(Response::FORMAT_JSON, $response->format);
        self::assertStringContainsString('application/json', (string) $response->getHeaders()->get('Content-Type'));
        self::assertSame('not_found', $this->payload($output)['error']['code']);
    }

    public function testItDoesNotRewriteAnAlreadySentResponse(): void
    {
        $response = $this->app->getResponse();
        $response->statusCode = 200;
        $response->format = Response::FORMAT_HTML;
        $response->data = ['already' => 'sent'];
        $response->content = '{"already":"sent"}';
        $response->isSent = true;

        $output = $this->render(new NotFoundHttpException('missing thing'));

        self::assertSame('', $output);
        self::assertSame(200, $response->statusCode);
        self::assertSame(Response::FORMAT_HTML, $response->format);
        self::assertSame(['already' => 'sent'], $response->data);
        self::assertSame('{"already":"sent"}', $response->content);
        self::assertTrue($response->isSent);
    }

    private function render(Throwable $exception): string
    {
        ob_start();

        try {
            (new DictionaryTestableHttpErrorHandler())->render($exception);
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
}

/**
 * Exposes the protected rendering path.
 */
final class DictionaryTestableHttpErrorHandler extends HttpErrorHandler
{
    public function render(Throwable $exception): void
    {
        $this->renderException($exception);
    }
}
