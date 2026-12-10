<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Http\Error;

use App\Presentation\Http\Error\ErrorFamily;
use PHPUnit\Framework\TestCase;

/**
 * The published catalog is part of the API contract: any divergence between
 * the document and the code must fail here.
 */
final class ErrorCatalogDocumentationTest extends TestCase
{
    public function testTheDocumentedCatalogMatchesTheCode(): void
    {
        $document = dirname(__DIR__, 5) . '/docs/api-errors.md';

        self::assertFileExists($document);

        $rows = $this->catalogRows((string) file_get_contents($document));

        self::assertCount(count(ErrorFamily::cases()), $rows, 'The document must list every family exactly once.');

        foreach (ErrorFamily::cases() as $family) {
            self::assertArrayHasKey($family->value, $rows, "Missing family '{$family->value}' in the catalog.");
            self::assertSame($family->httpStatus(), $rows[$family->value]['status']);
            self::assertSame($family->publicMessage(), $rows[$family->value]['message']);
        }
    }

    /**
     * @return array<string, array{status: int, message: string}>
     */
    private function catalogRows(string $document): array
    {
        $rows = [];

        foreach (explode("\n", $document) as $line) {
            if (!preg_match('/^\|\s*(\d{3})\s*\|\s*`([a-z_]+)`\s*\|.*\|\s*`([^`]+)`\s*\|\s*$/', trim($line), $matches)) {
                continue;
            }

            $rows[$matches[2]] = [
                'status' => (int) $matches[1],
                'message' => $matches[3],
            ];
        }

        return $rows;
    }
}
