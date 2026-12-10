<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Http\Error;

use App\Presentation\Http\Error\ErrorFamily;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use yii\web\Response;

final class ErrorFamilyTest extends TestCase
{
    /**
     * @return array<string, array{ErrorFamily, int, string, string}>
     */
    public static function families(): array
    {
        return [
            'bad request' => [ErrorFamily::BadRequest, 400, 'bad_request', 'Bad Request'],
            'unauthorized' => [ErrorFamily::Unauthorized, 401, 'unauthorized', 'Unauthorized'],
            'forbidden' => [ErrorFamily::Forbidden, 403, 'forbidden', 'Forbidden'],
            'not found' => [ErrorFamily::NotFound, 404, 'not_found', 'Not Found'],
            'method not allowed' => [
                ErrorFamily::MethodNotAllowed,
                405,
                'method_not_allowed',
                'Method Not Allowed',
            ],
            'unsupported media type' => [
                ErrorFamily::UnsupportedMediaType,
                415,
                'unsupported_media_type',
                'Unsupported Media Type',
            ],
            'server error' => [ErrorFamily::ServerError, 500, 'server_error', 'Internal Server Error'],
        ];
    }

    #[DataProvider('families')]
    public function testItExposesCanonicalStatusAndPublicText(
        ErrorFamily $family,
        int $status,
        string $code,
        string $message,
    ): void {
        self::assertSame($status, $family->httpStatus());
        self::assertSame($code, $family->value);
        self::assertSame($message, $family->publicMessage());
    }

    public function testPublicMessagesComeFromTheFrameworkStatusTable(): void
    {
        foreach (ErrorFamily::cases() as $family) {
            self::assertSame(
                Response::$httpStatuses[$family->httpStatus()],
                $family->publicMessage(),
                "Family '{$family->value}' must use the framework status text.",
            );
        }
    }

    public function testCatalogIsClosedAndStable(): void
    {
        $expected = [
            'bad_request',
            'unauthorized',
            'forbidden',
            'not_found',
            'method_not_allowed',
            'unsupported_media_type',
            'server_error',
        ];

        self::assertSame($expected, array_map(
            static fn(ErrorFamily $family): string => $family->value,
            ErrorFamily::cases(),
        ));
    }

    public function testPublicMessagesAreUniqueAndNotEmpty(): void
    {
        $messages = array_map(
            static fn(ErrorFamily $family): string => $family->publicMessage(),
            ErrorFamily::cases(),
        );

        self::assertCount(count(ErrorFamily::cases()), array_unique($messages));

        foreach ($messages as $message) {
            self::assertNotSame('', trim($message));
        }
    }
}
