<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use PHPUnit\Framework\TestCase;
use Yii;
use yii\web\Application;

/**
 * End-to-end wiring of the auth and user endpoints: container bindings, routes,
 * the variant-9 use of `yii\data\Pagination` / `yii\data\Sort`, and the response
 * contracts (success envelope for auth, Yii REST collection shape for the index).
 */
final class AuthAndUserEndpointsTest extends TestCase
{
    private Application $app;

    protected function setUp(): void
    {
        $root = dirname(__DIR__, 3);

        $_SERVER['SCRIPT_FILENAME'] = $root . '/public/index.php';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/users';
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

    public function testItLogsInWithAFixtureUser(): void
    {
        $payload = $this->callAction('auth/login', body: ['username' => 'admin', 'password' => 'admin']);

        self::assertSame(200, $this->app->response->statusCode);
        self::assertSame([
            'success' => true,
            'data' => [
                'user' => ['id' => 100, 'username' => 'admin'],
                'access_token' => '100-token',
            ],
        ], $payload);
    }

    public function testItRejectsInvalidCredentials(): void
    {
        $payload = $this->callAction('auth/login', body: ['username' => 'admin', 'password' => 'nope']);

        self::assertSame(401, $this->app->response->statusCode);
        self::assertSame([
            'success' => false,
            'error' => [
                'code' => 'unauthorized',
                'message' => 'Invalid credentials.',
                'status' => 401
            ],
        ], $payload);
    }

    public function testItRegistersANewUser(): void
    {
        $payload = $this->callAction('auth/register', body: ['username' => 'ana', 'password' => 'secret123']);

        self::assertSame(201, $this->app->response->statusCode);
        self::assertTrue($payload['success']);
        self::assertSame('ana', $payload['data']['user']['username']);
        self::assertIsInt($payload['data']['user']['id']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $payload['data']['access_token']);
    }

    public function testItRejectsATakenUsername(): void
    {
        $payload = $this->callAction('auth/register', body: ['username' => 'demo', 'password' => 'secret123']);

        self::assertSame(409, $this->app->response->statusCode);
        self::assertSame([
            'success' => false,
            'error' => [
                'code' => 'bad_request',
                'message' => 'Username already registered.',
                'status' => 409
            ],
        ], $payload);
    }

    public function testItValidatesTheRegistrationInput(): void
    {
        $payload = $this->callAction('auth/register', body: ['username' => 'a']);

        self::assertSame(400, $this->app->response->statusCode);
        self::assertFalse($payload['success']);
        self::assertSame('bad_request', $payload['error']['code']);
        self::assertSame('Validation failed.', $payload['error']['message']);
        self::assertArrayHasKey('username', $payload['error']['details']);
        self::assertArrayHasKey('password', $payload['error']['details']);
    }

    public function testItReturnsTheYiiRestCollectionShape(): void
    {
        $payload = $this->callAction('user/index');

        self::assertSame(200, $this->app->response->statusCode);
        self::assertSame([
            ['id' => 101, 'username' => 'demo'],
            ['id' => 100, 'username' => 'admin'],
        ], $payload['items'], 'Default order is id descending and no secret is exposed.');
        self::assertSame([
            'totalCount' => 2,
            'pageCount' => 1,
            'currentPage' => 1,
            'perPage' => 20,
        ], $payload['_meta']);
        self::assertArrayHasKey('self', $payload['_links']);
        self::assertArrayHasKey('first', $payload['_links']);
        self::assertArrayHasKey('last', $payload['_links']);
        self::assertArrayNotHasKey('next', $payload['_links'], 'A single page has no next link.');

        $headers = $this->app->response->getHeaders();
        self::assertSame('2', $headers->get('X-Pagination-Total-Count'));
        self::assertSame('1', $headers->get('X-Pagination-Page-Count'));
        self::assertSame('1', $headers->get('X-Pagination-Current-Page'));
        self::assertSame('20', $headers->get('X-Pagination-Per-Page'));
        self::assertSame(
            'X-Pagination-Total-Count, X-Pagination-Page-Count, X-Pagination-Current-Page, X-Pagination-Per-Page',
            (string) $headers->get('Access-Control-Expose-Headers'),
            'Browser clients must be allowed to read the pagination headers.',
        );
    }

    public function testItPaginatesWithYiiPagination(): void
    {
        $payload = $this->callAction('user/index', query: ['page' => '2', 'per-page' => '1']);

        self::assertSame([['id' => 100, 'username' => 'admin']], $payload['items']);
        self::assertSame([
            'totalCount' => 2,
            'pageCount' => 2,
            'currentPage' => 2,
            'perPage' => 1,
        ], $payload['_meta']);
        self::assertStringContainsString('page=1', $payload['_links']['prev']['href']);
        self::assertArrayNotHasKey('next', $payload['_links']);
        self::assertStringContainsString('per-page=1', $payload['_links']['self']['href']);

        $headers = $this->app->response->getHeaders();
        self::assertSame('2', $headers->get('X-Pagination-Total-Count'));
        self::assertSame('2', $headers->get('X-Pagination-Current-Page'));
        self::assertSame('1', $headers->get('X-Pagination-Per-Page'));
    }

    public function testItSortsWithTheAttributeWhitelist(): void
    {
        $ascending = $this->callAction('user/index', query: ['sort' => 'username']);

        self::assertSame('admin', $ascending['items'][0]['username']);

        $descending = $this->callAction('user/index', query: ['sort' => '-username']);

        self::assertSame('demo', $descending['items'][0]['username']);

        $ignored = $this->callAction('user/index', query: ['sort' => 'password_hash']);

        self::assertSame('demo', $ignored['items'][0]['username'], 'Attributes outside the whitelist fall back to the default order.');
    }

    public function testItClampsThePageSizeToTheConfiguredLimit(): void
    {
        $payload = $this->callAction('user/index', query: ['per-page' => '500']);

        self::assertSame(100, $payload['_meta']['perPage']);
        self::assertSame('100', $this->app->response->getHeaders()->get('X-Pagination-Per-Page'));
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function callAction(string $action, array $body = [], array $query = []): array
    {
        $this->app->response->statusCode = 200;
        $this->app->response->getHeaders()->removeAll();
        $this->app->request->setBodyParams($body);
        $this->app->request->setQueryParams($query);

        $payload = $this->app->runAction($action);

        self::assertIsArray($payload);

        return $payload;
    }
}
