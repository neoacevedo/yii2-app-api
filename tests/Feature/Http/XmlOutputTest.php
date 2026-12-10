<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;
use Yii;
use yii\web\Application;
use yii\web\Response;

/**
 * End-to-end XML output: the same logical payload is serialized by the
 * framework formatter after the negotiated format is applied.
 */
final class XmlOutputTest extends TestCase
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

        unset($_SERVER['HTTP_ACCEPT'], $_SERVER['CONTENT_TYPE']);
    }

    public function testTheHealthEnvelopeIsServedAsXml(): void
    {
        [$output, $response, $payload] = $this->invoke('health/index', 'application/xml');

        self::assertSame(Response::FORMAT_XML, $response->format);
        self::assertStringContainsString('application/xml', (string) $response->getHeaders()->get('Content-Type'));
        self::assertStringContainsString('charset=UTF-8', (string) $response->getHeaders()->get('Content-Type'));
        self::assertStringContainsString('encoding="UTF-8"', $output);

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml, 'Expected a well-formed XML body.');
        self::assertSame('response', $xml->getName());
        self::assertSame('true', (string) $xml->success);
        self::assertSame('ok', (string) $xml->data->status);
        self::assertSame('', (string) $xml->meta->request_id);
        $this->assertMirrorsPayload($xml, $payload);
    }

    public function testTheUsersCollectionIsServedAsXmlWithPaginationHeaders(): void
    {
        [$output, $response, $payload] = $this->invoke('user/index', 'application/xml');

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml);
        self::assertSame('response', $xml->getName());
        self::assertSame('101', (string) $xml->items->item[0]->id);
        self::assertSame('demo', (string) $xml->items->item[0]->username);
        self::assertSame('100', (string) $xml->items->item[1]->id);
        self::assertSame('2', (string) $xml->{'_meta'}->totalCount);
        self::assertSame('1', (string) $xml->{'_meta'}->pageCount);
        self::assertStringContainsString('page=1', (string) $xml->{'_links'}->self->href);
        $this->assertMirrorsPayload($xml, $payload);

        $headers = $response->getHeaders();
        self::assertSame('2', $headers->get('X-Pagination-Total-Count'));
        self::assertSame('1', $headers->get('X-Pagination-Page-Count'));
        self::assertSame('1', $headers->get('X-Pagination-Current-Page'));
        self::assertSame('20', $headers->get('X-Pagination-Per-Page'));
        self::assertSame(
            'X-Pagination-Total-Count, X-Pagination-Page-Count, X-Pagination-Current-Page, X-Pagination-Per-Page',
            (string) $headers->get('Access-Control-Expose-Headers'),
            'Browser clients must be allowed to read the pagination headers in XML too.',
        );
        self::assertStringContainsString('Accept', (string) $headers->get('Vary'));
    }

    /**
     * @return array<string, array{string, array<string, mixed>, int, string}>
     */
    public static function deliberateErrors(): array
    {
        return [
            'invalid credentials' => [
                'auth/login',
                ['username' => 'admin', 'password' => 'nope'],
                401,
                'unauthorized',
            ],
            'taken username' => [
                'auth/register',
                ['username' => 'demo', 'password' => 'secret123'],
                409,
                'bad_request',
            ],
            'validation failed' => [
                'auth/register',
                ['username' => 'a'],
                400,
                'bad_request',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('deliberateErrors')]
    public function testDeliberateErrorsAreServedAsXml(
        string $route,
        array $body,
        int $status,
        string $code,
    ): void {
        [$output, $response, $payload] = $this->invoke($route, 'application/xml', $body);

        self::assertSame($status, $response->statusCode);

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml);
        self::assertSame('response', $xml->getName());
        self::assertSame('false', (string) $xml->success);
        self::assertSame($code, (string) $xml->error->code);
        self::assertSame((string) $status, (string) $xml->error->status);
        $this->assertMirrorsPayload($xml, $payload);
    }

    public function testValidationErrorsKeepTheirDetailsInXml(): void
    {
        [$output, $response, $payload] = $this->invoke('auth/register', 'application/xml', ['username' => 'a']);

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml);
        self::assertSame('response', $xml->getName());
        self::assertSame('Validation failed.', (string) $xml->error->message);
        self::assertTrue(isset($xml->error->details->username));
        self::assertTrue(isset($xml->error->details->password));
        $this->assertMirrorsPayload($xml, $payload);
    }

    public function testSpecialCharactersAreEscaped(): void
    {
        [$output, $response, $payload] = $this->invoke(
            'auth/register',
            'application/xml',
            ['username' => 'a&b', 'password' => 'secret123'],
        );

        self::assertStringContainsString('a&amp;b', $output);

        $xml = simplexml_load_string($output);

        self::assertNotFalse($xml);
        self::assertSame('response', $xml->getName());
        self::assertSame('a&b', (string) $xml->data->user->username);
        $this->assertMirrorsPayload($xml, $payload);
    }

    public function testTheJsonOutputIsUnchanged(): void
    {
        [$output, $response] = $this->invoke('health/index', null);

        self::assertSame(Response::FORMAT_JSON, $response->format);
        self::assertStringContainsString('application/json', (string) $response->getHeaders()->get('Content-Type'));

        $payload = json_decode($output, true);

        self::assertIsArray($payload);
        self::assertTrue($payload['success']);
        self::assertSame('ok', $payload['data']['status']);
    }

    /**
     * Asserts that the XML is exactly the logical payload: same fields, same
     * values, no attributes and no type information.
     *
     * @param array<string, mixed> $payload
     */
    private function assertMirrorsPayload(SimpleXMLElement $element, array $payload): void
    {
        self::assertSame(0, count($element->attributes()), 'The XML must not add attributes.');

        $childNames = [];
        foreach ($element->children() as $child) {
            $childNames[] = $child->getName();
        }

        foreach ($payload as $key => $value) {
            $key = (string) $key;

            if (is_array($value) && array_is_list($value)) {
                $container = $element->{$key};
                self::assertSame(0, count($container->attributes()));
                self::assertSame(
                    count($value),
                    count($container->item),
                    sprintf('List "%s" must use one <item> per element.', $key),
                );

                foreach (array_values($value) as $index => $row) {
                    if (is_array($row)) {
                        $this->assertMirrorsPayload($container->item[$index], $row);
                    } else {
                        self::assertSame((string) $row, (string) $container->item[$index]);
                    }
                }

                continue;
            }

            self::assertContains($key, $childNames, sprintf('Missing field "%s" in the XML.', $key));

            $field = $element->{$key};
            self::assertSame(0, count($field->attributes()), sprintf('Field "%s" must not add attributes.', $key));

            if (is_array($value)) {
                $this->assertMirrorsPayload($field, $value);
            } elseif (is_bool($value)) {
                self::assertSame($value ? 'true' : 'false', (string) $field);
            } else {
                self::assertSame((string) $value, (string) $field);
            }
        }

        foreach ($childNames as $name) {
            if ($name === 'item') {
                continue;
            }

            self::assertArrayHasKey($name, $payload, sprintf('Unexpected field "%s" in the XML.', $name));
        }
    }

    /**
     * @param array<string, mixed> $body
     * @return array{string, Response, array<string, mixed>}
     */
    private function invoke(string $route, ?string $accept, array $body = []): array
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

        $response->data = $payload;

        ob_start();

        try {
            $response->send();
        } finally {
            $output = (string) ob_get_clean();
        }

        return [$output, $response, $payload];
    }
}
