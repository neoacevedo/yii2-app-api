<?php

declare(strict_types=1);

namespace Tests\Unit\Documentation;

use PHPUnit\Framework\TestCase;

/**
 * The public documentation is part of the delivery contract: clients must be
 * able to learn the negotiated format, the 406 and the XML shape without
 * reading the code.
 */
final class ApiFormatDocumentationTest extends TestCase
{
    public function testTheErrorCatalogDocumentsTheNegotiatedResponseFormat(): void
    {
        $document = $this->document('docs/api-errors.md');

        self::assertStringContainsString('formato de respuesta negociado', $document);
        self::assertStringContainsString('JSON por defecto', $document);
        self::assertStringContainsString('406', $document);
        self::assertStringContainsString('XML mal formado', $document);
        self::assertStringContainsString('```xml', $document);
    }

    public function testTheReadmeDocumentsBothHeadersAndTheXmlShape(): void
    {
        $readme = $this->document('README.md');

        self::assertStringContainsString('`Accept`', $readme);
        self::assertStringContainsString('`Content-Type`', $readme);
        self::assertStringContainsString('406', $readme);
        self::assertStringContainsString('<response>', $readme);
        self::assertStringContainsString('<item>', $readme);
        self::assertStringContainsString('elemento vacío', $readme);
        self::assertGreaterThanOrEqual(
            2,
            substr_count($readme, '```xml'),
            'The README must show an XML request and an XML response example.',
        );
    }

    public function testTheArchitectureReflectsFormatNegotiationAndXmlParsing(): void
    {
        $architecture = $this->document('docs/architecture.md');

        self::assertStringContainsString('Negociación de formato', $architecture);
        self::assertStringContainsString('XML de entrada', $architecture);
    }

    private function document(string $relativePath): string
    {
        $path = dirname(__DIR__, 3) . '/' . $relativePath;

        self::assertFileExists($path);

        // Markdown wraps prose at will: compare with collapsed whitespace so the
        // assertions describe the content, not the line breaks.
        return trim((string) preg_replace('/\s+/', ' ', (string) file_get_contents($path)));
    }
}
