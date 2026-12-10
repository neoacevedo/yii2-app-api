<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use Yii;
use yii\web\Application;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * End-to-end XML input: the request component reads the raw body, the parser
 * turns it into body params and the existing endpoint validation applies.
 */
final class XmlInputTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 3);

        $_SERVER['SCRIPT_FILENAME'] = $root . '/public/index.php';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/auth/login';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['CONTENT_TYPE'] = 'application/xml';
        $_POST = [];

        $this->app = new Application(require $root . '/config/web.php');
        $this->app->getErrorHandler()->discardExistingOutput = false;

        Yii::getLogger()->messages = [];
    }

    protected function tearDown(): void
    {
        $this->app->getErrorHandler()->unregister();
        Yii::$app = null;

        unset($_SERVER['HTTP_ACCEPT'], $_SERVER['CONTENT_TYPE']);
    }

    public function testItLogsInWithAnXmlBody(): void
    {
        $payload = $this->call(
            'auth/login',
            '<login><username>admin</username><password>admin</password></login>',
            'application/xml',
        );

        self::assertSame(200, $this->app->getResponse()->statusCode);
        self::assertTrue($payload['success']);
        self::assertSame('100-token', $payload['data']['access_token']);
    }

    public function testItRegistersWithAnXmlBody(): void
    {
        $payload = $this->call(
            'auth/register',
            '<register><username>ana</username><password>secret123</password></register>',
            'application/xml',
        );

        self::assertSame(201, $this->app->getResponse()->statusCode);
        self::assertSame('ana', $payload['data']['user']['username']);
    }

    public function testItAcceptsTextXmlWithACharset(): void
    {
        $payload = $this->call(
            'auth/login',
            '<login><username>admin</username><password>admin</password></login>',
            'text/xml; charset=UTF-8',
        );

        self::assertSame(200, $this->app->getResponse()->statusCode);
        self::assertTrue($payload['success']);
    }

    public function testItAppliesTheExistingValidationToXml(): void
    {
        $payload = $this->call(
            'auth/register',
            '<register><username>a</username></register>',
            'application/xml',
        );

        self::assertSame(400, $this->app->getResponse()->statusCode);
        self::assertSame('Validation failed.', $payload['error']['message']);
        self::assertArrayHasKey('username', $payload['error']['details']);
        self::assertArrayHasKey('password', $payload['error']['details']);
    }

    public function testItIgnoresUnknownElements(): void
    {
        $payload = $this->call(
            'auth/login',
            '<login><username>admin</username><password>admin</password><remember>yes</remember></login>',
            'application/xml',
        );

        self::assertSame(200, $this->app->getResponse()->statusCode);
        self::assertTrue($payload['success']);
    }

    public function testItKeepsJsonInputUnchanged(): void
    {
        $payload = $this->call(
            'auth/login',
            '{"username":"admin","password":"admin"}',
            'application/json',
        );

        self::assertSame(200, $this->app->getResponse()->statusCode);
        self::assertSame(Response::FORMAT_JSON, $this->app->getResponse()->format);
        self::assertTrue($payload['success']);
    }

    public function testItKeepsInputAndOutputFormatsIndependent(): void
    {
        $jsonOut = $this->call(
            'auth/login',
            '<login><username>admin</username><password>admin</password></login>',
            'application/xml',
            'application/json',
        );

        self::assertSame(Response::FORMAT_JSON, $this->app->getResponse()->format);
        self::assertTrue($jsonOut['success']);

        $xmlOut = $this->call(
            'auth/login',
            '{"username":"admin","password":"admin"}',
            'application/json',
            'application/xml',
        );

        self::assertSame(Response::FORMAT_XML, $this->app->getResponse()->format);
        self::assertTrue($xmlOut['success']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeBodies(): array
    {
        return [
            'malformed' => ['<login><username>'],
            'multiple roots' => ['<first/><second/>'],
            'duplicated field' => [
                '<login><username>admin</username><username>other</username><password>admin</password></login>',
            ],
            'doctype' => ['<!DOCTYPE login><login><username>admin</username><password>admin</password></login>'],
            'entity' => [
                '<!DOCTYPE login [<!ENTITY injected "admin">]><login><username>&injected;</username><password>admin</password></login>',
            ],
        ];
    }

    #[DataProvider('unsafeBodies')]
    public function testItAnswersBadRequestForUnsafeXml(string $body): void
    {
        try {
            $this->call('auth/login', $body, 'application/xml');
            self::fail('Expected a BadRequestHttpException.');
        } catch (BadRequestHttpException $exception) {
            $output = $this->render($exception);
        }

        self::assertSame(400, $this->app->getResponse()->statusCode);
        self::assertSame(Response::FORMAT_JSON, $this->app->getResponse()->format);

        $payload = json_decode($output, true);

        self::assertIsArray($payload);
        self::assertSame('bad_request', $payload['error']['code']);
        self::assertSame(400, $payload['error']['status']);
    }

    /**
     * @return array<string, mixed>
     */
    private function call(string $route, string $body, string $contentType, ?string $accept = null): array
    {
        $response = $this->app->getResponse();
        $response->statusCode = 200;
        $response->format = Response::FORMAT_JSON;
        $response->getHeaders()->removeAll();

        $request = $this->app->getRequest();
        $request->setRawBody($body);
        $request->setBodyParams(null);
        $request->setAcceptableContentTypes(
            $accept === null ? [] : $request->parseAcceptHeader($accept),
        );

        $_SERVER['CONTENT_TYPE'] = $contentType;

        $payload = $this->app->runAction($route);

        self::assertIsArray($payload);

        return $payload;
    }

    private function render(Throwable $exception): string
    {
        ob_start();

        try {
            $this->app->getErrorHandler()->handleException($exception);
        } finally {
            $output = (string) ob_get_clean();
        }

        return $output;
    }
}
