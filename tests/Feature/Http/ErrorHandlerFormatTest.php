<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Presentation\Http\Error\HttpErrorHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use Yii;
use yii\web\Application;
use yii\web\MethodNotAllowedHttpException;
use yii\web\NotAcceptableHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Failures that happen before a controller runs (routing, method, unexpected
 * errors) must also respect the negotiated response format.
 */
final class ErrorHandlerFormatTest extends TestCase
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
                    'class' => FormatTestableHttpErrorHandler::class,
                ],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        $this->app->getErrorHandler()->unregister();
        Yii::$app = null;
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
    public function testItRendersFailuresInXmlWhenRequested(Throwable $exception, int $status, string $code): void
    {
        $this->accept('application/xml');

        $output = $this->render($exception);
        $response = $this->app->getResponse();

        self::assertSame($status, $response->statusCode);
        self::assertSame(Response::FORMAT_XML, $response->format);
        self::assertStringContainsString('application/xml', (string) $response->getHeaders()->get('Content-Type'));

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml, 'Expected a well-formed XML body.');
        self::assertSame('response', $xml->getName());
        self::assertSame('false', (string) $xml->success);
        self::assertSame($code, (string) $xml->error->code);
        self::assertSame((string) $status, (string) $xml->error->status);
    }

    public function testItKeepsJsonWhenTheClientOnlyAcceptsHtml(): void
    {
        $this->accept('text/html');

        $output = $this->render(new NotFoundHttpException('missing thing'));

        self::assertSame(Response::FORMAT_JSON, $this->app->getResponse()->format);
        self::assertStringContainsString('application/json', (string) $this->app->getResponse()->getHeaders()->get('Content-Type'));

        $payload = json_decode($output, true);

        self::assertIsArray($payload);
        self::assertSame('not_found', $payload['error']['code']);
    }

    public function testItKeepsMethodNotAllowedWhenTheClientOnlyAcceptsHtml(): void
    {
        $this->accept('text/html');

        $output = $this->render(new MethodNotAllowedHttpException('method not allowed'));
        $response = $this->app->getResponse();

        self::assertSame(405, $response->statusCode);
        self::assertSame(Response::FORMAT_JSON, $response->format);

        $payload = json_decode($output, true);

        self::assertIsArray($payload);
        self::assertSame('method_not_allowed', $payload['error']['code']);
        self::assertSame(405, $payload['error']['status']);
    }

    public function testItServesThe406EnvelopeInJson(): void
    {
        $this->accept('text/html');

        $output = $this->render(new NotAcceptableHttpException('none acceptable'));
        $response = $this->app->getResponse();

        self::assertSame(406, $response->statusCode);
        self::assertSame(Response::FORMAT_JSON, $response->format);

        $payload = json_decode($output, true);

        self::assertIsArray($payload);
        self::assertSame('bad_request', $payload['error']['code']);
        self::assertSame(406, $payload['error']['status']);
    }

    public function testItAddsVaryAcceptToEarlyFailures(): void
    {
        $this->accept('application/xml');

        $this->render(new NotFoundHttpException('missing thing'));

        self::assertStringContainsString(
            'Accept',
            (string) $this->app->getResponse()->getHeaders()->get('Vary'),
        );
    }

    public function testItDoesNotRewriteAnAlreadySentResponse(): void
    {
        $this->accept('application/xml');

        $response = $this->app->getResponse();
        $response->statusCode = 200;
        $response->format = Response::FORMAT_HTML;
        $response->data = ['already' => 'sent'];
        $response->content = 'already sent';
        $response->isSent = true;

        $output = $this->render(new NotFoundHttpException('missing thing'));

        self::assertSame('', $output);
        self::assertSame(200, $response->statusCode);
        self::assertSame(Response::FORMAT_HTML, $response->format);
        self::assertSame(['already' => 'sent'], $response->data);
        self::assertSame('already sent', $response->content);
    }

    private function accept(string $accept): void
    {
        $request = $this->app->getRequest();
        $request->setAcceptableContentTypes($request->parseAcceptHeader($accept));
    }

    private function render(Throwable $exception): string
    {
        ob_start();

        try {
            (new FormatTestableHttpErrorHandler())->render($exception);
        } finally {
            $output = (string) ob_get_clean();
        }

        return $output;
    }
}

/**
 * Exposes the protected rendering path.
 */
final class FormatTestableHttpErrorHandler extends HttpErrorHandler
{
    public function render(Throwable $exception): void
    {
        $this->renderException($exception);
    }
}
