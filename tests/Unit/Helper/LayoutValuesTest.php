<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qliframe\Tests\Unit\Helper;

use Hoochicken\Module\Qliframe\Site\Helper\LayoutValues;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LayoutValues::class)]
final class LayoutValuesTest extends TestCase
{
    /** @return iterable<string, array{mixed, int}> */
    public static function clicksolutions(): iterable
    {
        yield 'zero' => ['0', 0];
        yield 'two' => ['2', 2];
        yield 'pita' => [100, 100];
        yield 'missing' => [null, 0];
        yield 'unknown asks once' => ['7', 1];
    }

    #[DataProvider('clicksolutions')]
    public function testClicksolution(mixed $value, int $expected): void
    {
        $this->assertSame($expected, LayoutValues::clicksolution($value));
    }

    public function testConfirmTextIsOneLineWithoutHtmlAndQuotes(): void
    {
        $this->assertSame('Click OK, its fine?', LayoutValues::confirmText("<p>Click OK, it's \"fine\"?</p>"));
        $this->assertSame('Line oneline two', LayoutValues::confirmText("Line one\r\nline two"));
    }

    public function testIframeAttributesLegacyFormFitsInSingleQuotedJsString(): void
    {
        $this->assertSame('allow=\\\'autoplay\\\' allowfullscreen', LayoutValues::iframeAttributesLegacy('allow="autoplay" allowfullscreen'));
    }

    public function testPitaTextsOnlyForPitaSolution(): void
    {
        $this->assertSame('', LayoutValues::pitaTexts(3, "a\nb"));
        $this->assertSame('Sure?~~Really?', LayoutValues::pitaTexts(100, "Sure?\r\nReally?\r\n"));
        $this->assertSame('Sure?~~Really?', LayoutValues::pitaTexts(100, "Sure?\r\n\r\nReally?\r\n"));
    }

    public function testUniqueIsHexAndDiffers(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{12}$/', LayoutValues::unique());
        $this->assertNotSame(LayoutValues::unique(), LayoutValues::unique());
    }

    /** @return iterable<string, array{string, string, ?string}> */
    public static function images(): iterable
    {
        yield 'none' => ['', 'images/x.png', null];
        yield 'predefined' => ['maps', '', 'http://site/media/mod_qliframe/images/maps.png'];
        yield 'custom' => ['custom', 'images/carolushaus/anfahrt.png', 'http://site/images/carolushaus/anfahrt.png'];
        yield 'custom media field suffix' => ['custom', 'images/a.png#joomlaImage://local-images/a.png?width=10&height=5', 'http://site/images/a.png'];
        yield 'custom absolute' => ['custom', 'https://cdn.example.org/a.png', 'https://cdn.example.org/a.png'];
        yield 'custom without image' => ['custom', '', null];
        yield 'unknown' => ['foo', '', null];
    }

    #[DataProvider('images')]
    public function testImageUrl(string $button, string $custom, ?string $expected): void
    {
        $this->assertSame($expected, LayoutValues::imageUrl($button, $custom, 'http://site/'));
    }

    public function testOnclickArgumentsAreSafeJsAndHtml(): void
    {
        $onclick = LayoutValues::onclick(2, 'abc', 'https://x.org/?a=1&b=\'2\'"><script>', 'allow="autoplay"', "https://a.js\nhttps://b.js", 'Ok?', '');

        $this->assertStringStartsWith("qliframeLoadIframe2ClickSolution('abc', 'https://x.org/?a=1\\u0026b=\\u00272\\u0027\\u0022\\u003E\\u003Cscript\\u003E', 'allow=\\u0027autoplay\\u0027', 'https://a.js\\nhttps://b.js', 'Ok?', '')", $onclick);
        $this->assertDoesNotMatchRegularExpression('/["<>&]/', $onclick);
    }

    public function testJsStringKeepsUnicode(): void
    {
        $this->assertSame("'Zustimmung für Karte'", LayoutValues::jsString('Zustimmung für Karte'));
    }
}
