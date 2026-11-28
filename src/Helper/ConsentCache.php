<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qliframe\Site\Helper;

use Joomla\Session\SessionInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Remembers in the visitor's session the domains (scheme + host) the visitor already consented to,
 * so that with option "iframe_cache" the iframe of such a domain is shown without asking again.
 */
final readonly class ConsentCache
{
    public const SESSION_KEY = 'mod_qliframe.domains';

    public function __construct(private SessionInterface $session) {}

    /** "https://www.google.com/maps/embed?pb=…" → "https://www.google.com"; '' without host */
    public static function domain(string $url): string
    {
        $parts = parse_url(trim($url));
        if (!\is_array($parts) || empty($parts['host'])) {
            return '';
        }

        return strtolower(\sprintf('%s://%s', $parts['scheme'] ?? '', $parts['host']));
    }

    public function memorize(string $url): bool
    {
        $domain = self::domain($url);
        if ('' === $domain) {
            return false;
        }
        $domains = $this->domains();
        $domains[$domain] = true;
        $this->session->set(self::SESSION_KEY, $domains);

        return true;
    }

    public function isMemorized(string $url): bool
    {
        $domain = self::domain($url);

        return '' !== $domain && isset($this->domains()[$domain]);
    }

    public function forget(): void
    {
        $this->session->set(self::SESSION_KEY, []);
    }

    /** @return array<string, true> */
    private function domains(): array
    {
        $domains = $this->session->get(self::SESSION_KEY, []);

        return \is_array($domains) ? $domains : [];
    }
}
