<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use App\Presentation\Http\Error\HttpErrorHandler;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;
use Yii;
use yii\web\Application;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * The XML error envelope exposes the same diagnostic detail as JSON in
 * development, and none in production.
 */
final class ErrorHandlerXmlDetailTest extends TestCase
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
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Yii::$app = null;
    }

    public function testDevelopmentIncludesTheSameTechnicalDetailsInXml(): void
    {
        $this->accept('application/xml');

        $handler = new XmlDetailTestableHttpErrorHandler();
        $handler->debugForTests = true;

        $output = $this->render($handler, new RuntimeException('boom'));
        $response = $this->app->getResponse();

        self::assertSame(500, $response->statusCode);
        self::assertSame(Response::FORMAT_XML, $response->format);

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml);
        self::assertSame('response', $xml->getName());
        self::assertSame('false', (string) $xml->success);
        self::assertSame('server_error', (string) $xml->error->code);
        self::assertSame('boom', (string) $xml->error->message);
        self::assertSame('500', (string) $xml->error->status);
        self::assertSame(RuntimeException::class, (string) $xml->error->details->type);
        self::assertNotSame('', (string) $xml->error->details->file);
        self::assertGreaterThan(0, (int) (string) $xml->error->details->line);
        self::assertGreaterThan(0, count($xml->error->details->trace->item));
    }

    public function testProductionOmitsTheTechnicalDetailsInXml(): void
    {
        $this->accept('application/xml');

        $handler = new XmlDetailTestableHttpErrorHandler();
        $handler->debugForTests = false;

        $output = $this->render($handler, new NotFoundHttpException('missing thing'));
        $response = $this->app->getResponse();

        self::assertSame(404, $response->statusCode);
        self::assertSame(Response::FORMAT_XML, $response->format);

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml);
        self::assertSame('response', $xml->getName());
        self::assertSame('not_found', (string) $xml->error->code);
        self::assertSame('Not Found', (string) $xml->error->message);
        self::assertFalse(isset($xml->error->details));
    }

    private function accept(string $accept): void
    {
        $request = $this->app->getRequest();
        $request->setAcceptableContentTypes($request->parseAcceptHeader($accept));
    }

    private function render(HttpErrorHandler $handler, Throwable $exception): string
    {
        ob_start();

        try {
            $handler->render($exception);
        } finally {
            $output = (string) ob_get_clean();
        }

        return $output;
    }
}

/**
 * Exposes the protected rendering path and doubles the debug flag.
 */
final class XmlDetailTestableHttpErrorHandler extends HttpErrorHandler
{
    public bool $debugForTests = false;

    public function render(Throwable $exception): void
    {
        $this->renderException($exception);
    }

    protected function isDebug(): bool
    {
        return $this->debugForTests;
    }
}
