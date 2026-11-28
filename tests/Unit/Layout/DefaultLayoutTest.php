<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Renders tmpl/default.php with the variables QliframeHelper::getLayoutVariables() provides.
 */

namespace Hoochicken\Module\Qliframe\Tests\Unit\Layout;

use Hoochicken\Module\Qliframe\Site\Helper\LayoutValues;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class DefaultLayoutTest extends TestCase
{
    private ?Language $language = null;

    protected function setUp(): void
    {
        // Text::_() of the layout: the stub returns the key
        $this->language = Factory::$language;
        $language = $this->createStub(Language::class);
        $language->method('_')->willReturnArgument(0);
        Factory::$language = $language;
    }

    protected function tearDown(): void
    {
        Factory::$language = $this->language;
    }

    /** @param array<string, mixed> $overrides */
    private function render(array $overrides = []): \DOMXPath
    {
        $vars = $overrides + [
            'module' => (object) ['id' => 1, 'module' => 'mod_qliframe'],
            'clicksolution' => 2,
            'iframe_url' => 'https://www.google.com/maps/embed?a=1&b=2',
            'iframe_position' => 'bottom',
            'iframe_cache' => true,
            'image' => null,
            'imageSrcAttribute' => '',
            'infotext' => '<p>Info <strong>text</strong></p>',
            'infotextDisplay' => true,
            'privacyReadText' => 'I have read it',
            'privacybutton' => true,
            'privacybuttonlabel' => 'Privacy <policy>',
            'privacylinkRoute' => '/index.php/datenschutz',
            'iframebuttonDisabled' => '',
            'iframebuttonlabel' => 'Show "map"',
            'unique' => 'abc123',
        ];
        $vars['onclick'] ??= LayoutValues::onclick($vars['clicksolution'], $vars['unique'], $vars['iframe_url'], 'allowfullscreen', '', 'Ok?', '');

        $html = (static function (array $vars): string {
            extract($vars);
            ob_start();
            require __DIR__ . '/../../../tmpl/default.php';

            return (string) ob_get_clean();
        })($vars);

        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NOERROR));

        return new \DOMXPath($dom);
    }

    public function testTwoClickShowsButtonsButNoIframe(): void
    {
        $x = $this->render();

        $this->assertSame(0, $x->query('//iframe')->length);
        $button = $x->query('//button[@id="qliframe_button_abc123"]')->item(0);
        $this->assertSame('Show "map"', trim($button->textContent));
        $this->assertStringStartsWith("qliframeLoadIframe2ClickSolution('abc123', 'https://www.google.com/maps/embed?a=1\\u0026b=2'", $button->getAttribute('onclick'));
        $this->assertSame(1, $x->query('//div[@id="qliframe_iframe_abc123" and contains(@class, "qliframe_empty")]')->length);
    }

    public function testPrivacyLinkAndLabelAreEscaped(): void
    {
        $link = $this->render()->query('//a[contains(@class, "privacy-button")]')->item(0);

        $this->assertSame('/index.php/datenschutz', $link->getAttribute('href'));
        $this->assertSame('_blank', $link->getAttribute('target'));
        $this->assertSame('Privacy <policy>', trim($link->textContent));
    }

    public function testNoClickShowsIframeWithEscapedUrl(): void
    {
        $x = $this->render(['clicksolution' => 0, 'iframe_position' => 'top']);

        $iframe = $x->query('//iframe[@id="qliframe_frame_abc123"]')->item(0);
        $this->assertSame('https://www.google.com/maps/embed?a=1&b=2', $iframe->getAttribute('src'));
        $this->assertSame(0, $x->query('//button[contains(@class, "iframe-button ")]')->length);
        // top: iframe wrapper comes before the info
        $this->assertSame('qliframe_iframe_abc123', $x->query('//div[contains(@class, "wrapper")]/div')->item(0)->getAttribute('id'));
    }

    public function testImageButton(): void
    {
        $x = $this->render(['image' => 'http://site/media/mod_qliframe/images/maps.png', 'imageSrcAttribute' => 'src="http://site/media/mod_qliframe/images/maps.png"']);

        $input = $x->query('//input[@type="image"]')->item(0);
        $this->assertSame('http://site/media/mod_qliframe/images/maps.png', $input->getAttribute('src'));
        $this->assertSame('Show "map"', $input->getAttribute('alt'));
        $this->assertSame(0, $x->query('//div[contains(@class, "qliframe_empty")]')->length);
    }

    public function testThreeClickHasCheckboxAndDisabledButton(): void
    {
        $x = $this->render(['clicksolution' => 3, 'iframebuttonDisabled' => 'disabled']);

        $this->assertSame(1, $x->query('//input[@type="checkbox" and @id="qliframe_readprivacy_abc123"]')->length);
        $this->assertSame(1, $x->query('//button[@id="qliframe_button_abc123" and @disabled]')->length);
    }

    public function testCacheResetForm(): void
    {
        $this->assertSame(1, $this->render()->query('//form[@method="post"]/input[@name="qliframe_reset_cache" and @value="1"]')->length);
        $this->assertSame(0, $this->render(['iframe_cache' => false])->query('//form')->length);
    }
}
