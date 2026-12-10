<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\web\Application;
use yii\web\NotAcceptableHttpException;
use yii\web\Response;

/**
 * Response format negotiation is a delivery concern shared by every endpoint.
 * These tests run the real controller behaviors, not the negotiator in isolation.
 */
final class ContentNegotiationTest extends TestCase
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

        unset($_SERVER['HTTP_ACCEPT']);
    }

    #[DataProvider('formats')]
    public function testItSelectsTheResponseFormat(?string $accept, string $expected): void
    {
        $this->runRoute('health/index', $accept);

        self::assertSame($expected, $this->app->getResponse()->format);
    }

    /**
     * @return array<string, array{?string, string}>
     */
    public static function formats(): array
    {
        return [
            'no accept header' => [null, Response::FORMAT_JSON],
            'accepts anything' => ['*/*', Response::FORMAT_JSON],
            'json only' => ['application/json', Response::FORMAT_JSON],
            'xml only' => ['application/xml', Response::FORMAT_XML],
            'text/xml only' => ['text/xml', Response::FORMAT_XML],
            'equal quality falls back to json' => ['application/xml, application/json', Response::FORMAT_JSON],
            'xml has a higher quality' => ['application/xml;q=0.9, application/json;q=0.5', Response::FORMAT_XML],
            'json has a higher quality' => ['application/json;q=0.9, application/xml;q=0.5', Response::FORMAT_JSON],
            'unsupported plus wildcard' => ['text/html, */*;q=0.8', Response::FORMAT_JSON],
        ];
    }

    public function testItAddsVaryAcceptWhenThereAreSeveralFormats(): void
    {
        $this->runRoute('health/index', 'application/xml');

        self::assertStringContainsString(
            'Accept',
            (string) $this->app->getResponse()->getHeaders()->get('Vary'),
            'Caches must distinguish responses by the Accept header.',
        );
    }

    public function testItAnswers406InJsonWhenNoFormatIsAcceptable(): void
    {
        try {
            $this->runRoute('health/index', 'text/html');
            self::fail('Expected a NotAcceptableHttpException.');
        } catch (NotAcceptableHttpException $exception) {
            ob_start();
            try {
                $this->app->getErrorHandler()->handleException($exception);
            } finally {
                $output = (string) ob_get_clean();
            }
        }

        $response = $this->app->getResponse();

        self::assertSame(406, $response->statusCode);
        self::assertSame(Response::FORMAT_JSON, $response->format);

        $payload = json_decode($output, true);

        self::assertIsArray($payload, 'The 406 body must be JSON.');
        self::assertFalse($payload['success']);
        self::assertSame('bad_request', $payload['error']['code']);
        self::assertSame(406, $payload['error']['status']);
    }

    public function testItAppliesToEveryEndpoint(): void
    {
        $health = $this->runRoute('health/index', 'application/xml');

        self::assertSame(Response::FORMAT_XML, $this->app->getResponse()->format);
        self::assertArrayHasKey('data', $health);

        $users = $this->runRoute('user/index', 'application/xml');

        self::assertSame(Response::FORMAT_XML, $this->app->getResponse()->format);
        self::assertArrayHasKey('items', $users);
    }

    public function testItAppliesToAuthEndpoints(): void
    {
        $login = $this->runRoute(
            'auth/login',
            'application/xml',
            ['username' => 'admin', 'password' => 'admin'],
        );

        self::assertSame(Response::FORMAT_XML, $this->app->getResponse()->format);
        self::assertTrue($login['success']);

        $register = $this->runRoute(
            'auth/register',
            'application/xml',
            ['username' => 'ana', 'password' => 'secret123'],
        );

        self::assertSame(Response::FORMAT_XML, $this->app->getResponse()->format);
        self::assertSame(201, $this->app->getResponse()->statusCode);
        self::assertSame('ana', $register['data']['user']['username']);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function runRoute(string $route, ?string $accept, array $body = []): array
    {
        $response = $this->app->getResponse();
        $response->statusCode = 200;
        $response->format = Response::FORMAT_JSON;
        $response->getHeaders()->removeAll();

        $request = $this->app->getRequest();
        $request->setAcceptableContentTypes(
            $accept === null ? [] : $request->parseAcceptHeader($accept),
        );
        $request->setBodyParams($body);
        $request->setQueryParams([]);

        $payload = $this->app->runAction($route);

        self::assertIsArray($payload);

        return $payload;
    }
}
