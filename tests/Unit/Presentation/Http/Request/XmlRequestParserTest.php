<?php

declare(strict_types=1);

namespace Tests\Unit\Presentation\Http\Request;

use App\Presentation\Http\Request\XmlRequestParser;
use PHPUnit\Framework\TestCase;
use yii\web\BadRequestHttpException;

/**
 * The XML parser turns flat XML into the same body-params array the JSON
 * parser returns. Anything unsafe or ambiguous is a bad request.
 */
final class XmlRequestParserTest extends TestCase
{
    private XmlRequestParser $parser;

    protected function setUp(): void
    {
        $this->parser = new XmlRequestParser();
    }

    public function testItParsesFlatFields(): void
    {
        $fields = $this->parser->parse(
            '<register><username>demo</username><password>secret123</password></register>',
            'application/xml',
        );

        self::assertSame(['username' => 'demo', 'password' => 'secret123'], $fields);
    }

    public function testItAcceptsAnXmlDeclaration(): void
    {
        $fields = $this->parser->parse(
            '<?xml version="1.0" encoding="UTF-8"?><register><username>demo</username></register>',
            'application/xml',
        );

        self::assertSame(['username' => 'demo'], $fields);
    }

    public function testItReturnsAnEmptyArrayForAnEmptyBody(): void
    {
        self::assertSame([], $this->parser->parse('', 'application/xml'));
        self::assertSame([], $this->parser->parse("  \n\t ", 'application/xml'));
    }

    public function testItKeepsValuesUntrimmed(): void
    {
        self::assertSame(['password' => ' secret '], $this->parser->parse(
            '<register><password> secret </password></register>',
            'application/xml',
        ));
    }

    public function testItDecodesEscapedCharacters(): void
    {
        self::assertSame(['value' => 'a & b < c'], $this->parser->parse(
            '<root><value>a &amp; b &lt; c</value></root>',
            'application/xml',
        ));
    }

    public function testItIgnoresAttributes(): void
    {
        self::assertSame(['value' => 'kept'], $this->parser->parse(
            '<root><value id="1">kept</value></root>',
            'application/xml',
        ));
    }

    public function testItIgnoresForeignNamespaces(): void
    {
        self::assertSame(['value' => 'kept'], $this->parser->parse(
            '<root xmlns:foreign="urn:foreign"><foreign:value>ignored</foreign:value><value>kept</value></root>',
            'application/xml',
        ));
    }

    public function testItDoesNotInterpretNestedContentAsAScalar(): void
    {
        self::assertSame(['value' => ''], $this->parser->parse(
            '<root><value><nested>ignored</nested></value></root>',
            'application/xml',
        ));
    }

    public function testItRejectsMalformedXml(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('not well formed');

        $this->parser->parse('<root><value>', 'application/xml');
    }

    public function testItRejectsMultipleRoots(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->parser->parse('<first/><second/>', 'application/xml');
    }

    public function testItRejectsADoctype(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->parser->parse('<!DOCTYPE root><root><value>v</value></root>', 'application/xml');
    }

    public function testItRejectsEntities(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->parser->parse(
            '<!DOCTYPE root [<!ENTITY injected "value">]><root><value>&injected;</value></root>',
            'application/xml',
        );
    }

    public function testItRejectsDuplicatedScalarFields(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('repeats the field "value"');

        $this->parser->parse('<root><value>one</value><value>two</value></root>', 'application/xml');
    }

    public function testItRejectsBodiesOverTheLimit(): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('too large');

        $this->parser->parse(
            str_repeat('x', XmlRequestParser::MAX_BODY_BYTES + 1),
            'application/xml',
        );
    }

    public function testItRejectsExcessiveNesting(): void
    {
        $this->expectException(BadRequestHttpException::class);

        $this->parser->parse(
            str_repeat('<n>', 300) . str_repeat('</n>', 300),
            'application/xml',
        );
    }
}
