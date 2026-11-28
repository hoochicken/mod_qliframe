<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qliframe\Tests\Unit\Helper;

use Hoochicken\Module\Qliframe\Site\Helper\ConsentCache;
use Joomla\Session\SessionInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConsentCache::class)]
final class ConsentCacheTest extends TestCase
{
    /** session stub that keeps the values in an array */
    private function session(array $values = []): SessionInterface
    {
        $session = $this->createStub(SessionInterface::class);
        $session->method('get')->willReturnCallback(function (string $name, $default = null) use (&$values) {
            return $values[$name] ?? $default;
        });
        $session->method('set')->willReturnCallback(function (string $name, $value) use (&$values) {
            $values[$name] = $value;

            return null;
        });

        return $session;
    }

    public function testDomain(): void
    {
        $this->assertSame('https://www.google.com', ConsentCache::domain('https://WWW.Google.com/maps/embed?pb=1'));
        $this->assertSame('://player.vimeo.com', ConsentCache::domain('//player.vimeo.com/video/1'));
        $this->assertSame('', ConsentCache::domain('no url'));
        $this->assertSame('', ConsentCache::domain(''));
    }

    public function testMemorizeIsPerDomain(): void
    {
        $cache = new ConsentCache($this->session());

        $this->assertFalse($cache->isMemorized('https://www.google.com/maps/embed?pb=1'));
        $this->assertTrue($cache->memorize('https://www.google.com/maps/embed?pb=1'));
        $this->assertTrue($cache->isMemorized('https://www.google.com/maps/embed?pb=other'));
        $this->assertFalse($cache->isMemorized('https://www.youtube.com/embed/x'));
    }

    public function testMemorizeIgnoresValuesWithoutHost(): void
    {
        $cache = new ConsentCache($this->session());

        $this->assertFalse($cache->memorize('javascript:alert(1)'));
        $this->assertFalse($cache->isMemorized('javascript:alert(1)'));
    }

    public function testForget(): void
    {
        $cache = new ConsentCache($this->session([ConsentCache::SESSION_KEY => ['https://www.google.com' => true]]));

        $this->assertTrue($cache->isMemorized('https://www.google.com/x'));
        $cache->forget();
        $this->assertFalse($cache->isMemorized('https://www.google.com/x'));
    }

    public function testBrokenSessionValueIsIgnored(): void
    {
        $cache = new ConsentCache($this->session([ConsentCache::SESSION_KEY => 'garbage']));

        $this->assertFalse($cache->isMemorized('https://www.google.com/x'));
        $this->assertTrue($cache->memorize('https://www.google.com/x'));
    }
}
