<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qliframe\Site\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Pure PHP: turns param values into the values the layout (and template overrides) work with.
 */
final class LayoutValues
{
    /** Click solutions of the param "clicksolution" (100 = PITA, one confirm per line of "pitatexts") */
    public const CLICKSOLUTIONS = [0, 1, 2, 3, 100];

    /** Predefined button images in media/mod_qliframe/images/<name>.png */
    public const IMAGES = ['maps', 'video', 'vimeo', 'youtube'];

    private const JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    public static function clicksolution(mixed $value): int
    {
        $clicksolution = (int) $value;

        // unknown values: ask once rather than load the external content without consent
        return \in_array($clicksolution, self::CLICKSOLUTIONS, true) ? $clicksolution : 1;
    }

    /** Text of the browser's confirm() dialog: no HTML, no quotes, one line */
    public static function confirmText(string $text): string
    {
        return str_replace(['\'', '"', "\n", "\r"], '', strip_tags($text));
    }

    /** Legacy form for template overrides that build the onclick themselves: in a '…' JS string */
    public static function iframeAttributesLegacy(string $attributes): string
    {
        return str_replace('"', '\'', addslashes($attributes));
    }

    /** Lines of "pitatexts" joined by "~~" (the JS splits them again), only for the PITA solution */
    public static function pitaTexts(int $clicksolution, string $texts): string
    {
        if ($clicksolution <= 3) {
            return '';
        }
        $lines = array_filter(array_map(trim(...), preg_split('/\R/', $texts) ?: []), static fn(string $line): bool => '' !== $line);

        return implode('~~', $lines);
    }

    public static function unique(): string
    {
        return bin2hex(random_bytes(6));
    }

    /**
     * URL of the image button: predefined image of the module, or the custom media image
     * (value of a media field, maybe with "#joomlaImage://…" suffix), null for none.
     */
    public static function imageUrl(string $imageButton, string $customImage, string $rootUrl): ?string
    {
        $rootUrl = rtrim($rootUrl, '/') . '/';
        if (\in_array($imageButton, self::IMAGES, true)) {
            return $rootUrl . 'media/mod_qliframe/images/' . $imageButton . '.png';
        }
        if ('custom' !== $imageButton) {
            return null;
        }
        $image = trim(explode('#', $customImage, 2)[0]);
        if ('' === $image) {
            return null;
        }
        if (preg_match('#^(https?:)?//#i', $image)) {
            return $image;
        }

        return $rootUrl . ltrim($image, '/');
    }

    /**
     * onclick code of the buttons: qliframeLoadIframe<N>ClickSolution('<unique>', '<url>', …).
     * Every argument is a JS string that is also safe inside a double-quoted HTML attribute.
     */
    public static function onclick(int $clicksolution, string $unique, string $url, string $attributes, string $scripts, string $confirmText, string $pitaTexts): string
    {
        $arguments = array_map(
            self::jsString(...),
            [$unique, $url, str_replace('"', '\'', $attributes), trim($scripts), $confirmText, $pitaTexts]
        );

        return \sprintf('qliframeLoadIframe%dClickSolution(%s)', $clicksolution, implode(', ', $arguments));
    }

    /** JS string literal in single quotes without any raw quote, <, > or & in it */
    public static function jsString(string $value): string
    {
        return "'" . substr(json_encode($value, self::JSON_FLAGS | JSON_THROW_ON_ERROR), 1, -1) . "'";
    }
}
