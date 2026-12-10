<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Presentation\Http\Response\ApiResponse;
use PHPUnit\Framework\TestCase;
use Yii;

/**
 * Guards the test bootstrap: framework and project autoload are available
 * without starting an application.
 */
final class BootstrapTest extends TestCase
{
    public function testYiiIsLoadedWithoutApplication(): void
    {
        self::assertTrue(class_exists(Yii::class));
        self::assertNull(Yii::$app);
        self::assertFalse(YII_DEBUG);
        self::assertSame('test', YII_ENV);
        self::assertTrue(YII_ENV_TEST);
    }

    public function testProjectAutoloadWorks(): void
    {
        $payload = ApiResponse::error('boom', 'server_error');

        self::assertFalse($payload['success']);
        self::assertSame('server_error', $payload['error']['code']);
    }
}
