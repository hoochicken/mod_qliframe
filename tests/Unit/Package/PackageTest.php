<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Consistency checks between manifest, code, language files and media,
 * i.e. the things that break silently on install or update.
 */

namespace Hoochicken\Module\Qliframe\Tests\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';
    private const LANGUAGES = ['en-GB', 'de-DE'];

    /** params stored by 1.x installations: the names must not change */
    private const PARAMS = [
        'iframe_url', 'iframe_attributes', 'iframe_height', 'iframe_position', 'clicksolution', 'iframe_cache',
        'image_button', 'image', 'scripts_afterclickloaded', 'privacybutton', 'privacybuttonlabel', 'privacyItemId',
        'info', 'iframebuttonlabel', 'confirmtext', 'privacyReadText', 'pitatexts',
    ];

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/mod_qliframe.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'mod_qliframe.xml is not valid XML');

        return $xml;
    }

    /** @return array<string, string> */
    private static function ini(string $tag, string $file): array
    {
        $strings = parse_ini_file(self::ROOT . "/language/$tag/$file", false, INI_SCANNER_RAW);
        self::assertIsArray($strings, "$tag/$file is not a valid ini file");

        return $strings;
    }

    public function testManifestIsAJoomla6SiteModule(): void
    {
        $xml = self::manifest();

        $this->assertSame('module', (string) $xml['type']);
        $this->assertSame('site', (string) $xml['client']);
        $this->assertSame('upgrade', (string) $xml['method']);
        $this->assertSame('', (string) $xml['version']);
        $this->assertSame('Hoochicken\Module\Qliframe', (string) $xml->namespace);
        $this->assertSame('src', (string) $xml->namespace['path']);
        $this->assertSame('services', (string) $xml->xpath('//files/folder[@module="mod_qliframe"]')[0]);
        $this->assertFileExists(self::ROOT . '/services/provider.php');
        $this->assertFileExists(self::ROOT . '/src/Dispatcher/Dispatcher.php');
        $this->assertFileExists(self::ROOT . '/src/Helper/QliframeHelper.php');
        $this->assertSame([], $xml->xpath('//languages'), 'language files come with the module folder');
        $this->assertSame([], $xml->xpath('//fields[@addfieldpath]'));
        $this->assertSame([], $xml->xpath('//field[contains(@class, "btn-group")]'), 'use the switcher layout');

        foreach (['mod_qliframe.php', 'helper.php', 'php', 'css', 'js', 'index.html', 'tmpl/index.html'] as $legacy) {
            $this->assertFileDoesNotExist(self::ROOT . '/' . $legacy, "legacy file $legacy must be gone");
        }
    }

    public function testStoredParamNamesAreKept(): void
    {
        $names = array_map(strval(...), self::manifest()->xpath('//config//field/@name'));
        foreach (self::PARAMS as $param) {
            $this->assertContains($param, $names);
        }
    }

    public function testFilesListedInManifestExist(): void
    {
        $xml = self::manifest();
        foreach ($xml->files->children() as $node) {
            $this->assertFileExists(self::ROOT . '/' . $node);
        }
        foreach ($xml->media->children() as $node) {
            $this->assertFileExists(self::ROOT . '/' . $xml->media['folder'] . '/' . $node);
        }
        $this->assertSame('mod_qliframe', (string) $xml->media['destination']);
    }

    public function testAssetRegistryPointsToMediaFiles(): void
    {
        $registry = json_decode(file_get_contents(self::ROOT . '/media/joomla.asset.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('mod_qliframe', $registry['name']);
        $this->assertSame((string) self::manifest()->version, $registry['version']);

        // 'mod_qliframe/x.css' resolves to media/mod_qliframe/css/x.css (js likewise)
        foreach ($registry['assets'] as $asset) {
            [$extension, $file] = explode('/', $asset['uri'], 2);
            $this->assertSame('mod_qliframe', $extension);
            $folder = 'style' === $asset['type'] ? 'css' : 'js';
            $this->assertFileExists(self::ROOT . "/media/$folder/$file");
        }
        foreach (['maps', 'video', 'vimeo', 'youtube'] as $image) {
            $this->assertFileExists(self::ROOT . "/media/images/$image.png");
        }
    }

    public function testVersionsMatchUpdateServer(): void
    {
        $update = simplexml_load_file(self::ROOT . '/_jupdate/mod_qliframe.xml');
        $this->assertInstanceOf(\SimpleXMLElement::class, $update);
        $version = (string) self::manifest()->version;

        $this->assertSame($version, (string) $update->update->version);
        $this->assertStringContainsString("v$version.zip", (string) $update->update->downloads->downloadurl);
        $this->assertSame('mod_qliframe', (string) $update->update->element);
        $this->assertSame('site', (string) $update->update->client);
        $this->assertSame('8.3', (string) $update->update->php_minimum);
        $this->assertMatchesRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '6.2.0');
        $this->assertDoesNotMatchRegularExpression('/^' . $update->update->targetplatform['version'] . '$/', '5.4.0');
        $this->assertStringContainsString("## [$version]", file_get_contents(self::ROOT . '/CHANGELOG.md'));
    }

    /** @return iterable<string, array{string}> */
    public static function languages(): iterable
    {
        foreach (self::LANGUAGES as $tag) {
            yield $tag => [$tag];
        }
    }

    #[DataProvider('languages')]
    public function testAllUsedLanguageKeysAreTranslated(string $tag): void
    {
        $used = file_get_contents(self::ROOT . '/mod_qliframe.xml');
        foreach (['src/Helper/QliframeHelper.php', 'tmpl/default.php'] as $file) {
            $used .= file_get_contents(self::ROOT . '/' . $file);
        }
        preg_match_all('/\b(MOD_QLIFRAME[A-Z0-9_]*|COM_MODULES_[A-Z]+_FIELDSET_LABEL)\b/', $used, $matches);
        $strings = self::ini($tag, 'mod_qliframe.ini') + self::ini($tag, 'mod_qliframe.sys.ini');
        // COM_MODULES_<FIELDSET>_FIELDSET_LABEL are derived from the fieldset names, not written in the manifest
        foreach (self::manifest()->xpath('//fieldset/@name') as $fieldset) {
            if (!\in_array((string) $fieldset, ['basic', 'advanced'], true)) {
                $matches[0][] = 'COM_MODULES_' . strtoupper((string) $fieldset) . '_FIELDSET_LABEL';
            }
        }

        $missing = array_diff(array_unique($matches[0]), array_keys($strings));
        $this->assertSame([], array_values($missing), "keys used but not translated in $tag");
    }

    #[DataProvider('languages')]
    public function testSysIniHasNameAndDescription(string $tag): void
    {
        $sys = self::ini($tag, 'mod_qliframe.sys.ini');

        $this->assertArrayHasKey('MOD_QLIFRAME', $sys);
        $this->assertArrayHasKey('MOD_QLIFRAME_XML_DESCRIPTION', $sys);
    }

    #[DataProvider('languages')]
    public function testLanguageFilesHaveSameKeys(string $tag): void
    {
        $this->assertSame(array_keys(self::ini('en-GB', 'mod_qliframe.ini')), array_keys(self::ini($tag, 'mod_qliframe.ini')));
        $this->assertSame(array_keys(self::ini('en-GB', 'mod_qliframe.sys.ini')), array_keys(self::ini($tag, 'mod_qliframe.sys.ini')));
        $this->assertFileDoesNotExist(self::ROOT . "/language/$tag/$tag.mod_qliframe.ini");
        $this->assertStringNotContainsString('&', file_get_contents(self::ROOT . "/language/$tag/mod_qliframe.ini"), 'no HTML entities');
    }

    /** @return iterable<string, array{string}> */
    public static function phpFiles(): iterable
    {
        $root = realpath(self::ROOT);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $relative = substr(str_replace('\\', '/', $file->getPathname()), \strlen($root) + 1);
            if ('php' !== $file->getExtension() || preg_match('#^(vendor|\.git|tests)/#', $relative)) {
                continue;
            }
            yield $relative => [$file->getPathname()];
        }
    }

    #[DataProvider('phpFiles')]
    public function testPhpFileLints(string $path): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
    }
}
