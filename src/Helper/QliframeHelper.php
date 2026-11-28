<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qliframe\Site\Helper;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Layout data of the module and the com_ajax endpoints
 * (index.php?option=com_ajax&module=qliframe&method=<name>&format=json calls <name>Ajax()).
 */
class QliframeHelper
{
    /**
     * Variables of tmpl/default.php. The names are those of 1.x, template overrides rely on them.
     *
     * @return array<string, mixed>
     */
    public function getLayoutVariables(Registry $params, CMSApplicationInterface $app): array
    {
        $clicksolution = LayoutValues::clicksolution($params->get('clicksolution', 0));
        $iframe_url = trim((string) $params->get('iframe_url', ''));
        $iframe_cache = (bool) $params->get('iframe_cache', 1);

        // consent already given in this session for the domain → show the iframe right away
        if ($iframe_cache && 0 !== $clicksolution && $this->consentCache($app)?->isMemorized($iframe_url)) {
            $clicksolution = 0;
        }

        $confirmtext = LayoutValues::confirmText($this->textOrLanguageKey($params, 'confirmtext', Text::_('MOD_QLIFRAME_CONFIRMTEXTDEFAULT')));
        $attributes = (string) $params->get('iframe_attributes', 'allowfullscreen');
        $scripts_afterclickloaded = (string) $params->get('scripts_afterclickloaded', '');
        $pitatexts = LayoutValues::pitaTexts($clicksolution, (string) $params->get('pitatexts', ''));
        $imageButton = (string) $params->get('image_button', '');
        $image = LayoutValues::imageUrl($imageButton, (string) $params->get('image', ''), Uri::root());
        $privacyItemId = (int) $params->get('privacyItemId', 0);
        $privacyReadText = $this->textOrLanguageKey($params, 'privacyReadText', Text::_('MOD_QLIFRAME_PRIVACYREADTEXTDEFAULT'));
        $privacybuttonlabel = trim((string) $params->get('privacybuttonlabel', ''));
        $infotext = (string) $params->get('info', '');
        $unique = LayoutValues::unique();

        return [
            'clicksolution' => $clicksolution,
            'confirmtext' => $confirmtext,
            'privacybutton' => (bool) $params->get('privacybutton', 1) && 0 < $privacyItemId,
            'privacybuttonlabel' => '' !== $privacybuttonlabel ? $privacybuttonlabel : Text::_('MOD_QLIFRAME_PRIVACYBUTTON'),
            'privacyItemId' => $privacyItemId,
            'privacylinkRoute' => 0 < $privacyItemId ? Route::_('index.php?Itemid=' . $privacyItemId) : '',
            'privacyReadText' => $privacyReadText,
            'privacyReadTextDisplay' => '' !== trim(strip_tags($privacyReadText)),
            'iframe_url' => $iframe_url,
            'iframe_attributes' => LayoutValues::iframeAttributesLegacy($attributes),
            'iframe_cache' => $iframe_cache,
            'iframe_height' => (int) $params->get('iframe_height', 400),
            'iframe_position' => 'top' === $params->get('iframe_position', 'bottom') ? 'top' : 'bottom',
            'image' => $image,
            'imageButton' => $imageButton,
            'imageButtonDisplay' => null !== $image,
            'imageSrcAttribute' => null !== $image ? \sprintf('src="%s"', htmlspecialchars($image, ENT_QUOTES, 'UTF-8')) : '',
            'infotext' => $infotext,
            'infotextDisplay' => '' !== trim(strip_tags($infotext)),
            'iframebuttonDisabled' => 3 <= $clicksolution ? 'disabled' : '',
            'iframebuttonlabel' => $this->textOrLanguageKey($params, 'iframebuttonlabel', Text::_('MOD_QLIFRAME_IFRAMEBUTTONLABELDEFAULT')),
            'pitatexts' => $pitatexts,
            'scripts_afterclickloaded' => $scripts_afterclickloaded,
            'onclick' => LayoutValues::onclick($clicksolution, $unique, $iframe_url, $attributes, $scripts_afterclickloaded, $confirmtext, $pitatexts),
            'unique' => $unique,
            'unique_key' => 'qliframe_' . $unique,
        ];
    }

    /** com_ajax method "recieveQliframe" (name kept from 1.x): the visitor consented to the iframe_url */
    public function recieveQliframeAjax(): array
    {
        $app = Factory::getApplication();
        $url = $app->getInput()->post->getString('iframe_url', '');

        return ['memorized' => (bool) $this->consentCache($app)?->memorize($url)];
    }

    /** com_ajax method "resetQliframeCache": forget every consent of this session */
    public function resetQliframeCacheAjax(): array
    {
        $this->consentCache(Factory::getApplication())?->forget();

        return ['reset' => true];
    }

    public function consentCache(CMSApplicationInterface $app): ?ConsentCache
    {
        if (!method_exists($app, 'getSession')) {
            return null;
        }

        return new ConsentCache($app->getSession());
    }

    /**
     * Param value or its default; a value that is a language key (e.g. a key of a language override)
     * is replaced by its translation.
     */
    private function textOrLanguageKey(Registry $params, string $name, string $default): string
    {
        $value = (string) $params->get($name, '');
        if ('' === trim($value)) {
            return $default;
        }
        $key = trim(strip_tags($value));
        $translated = Text::_($key);

        return $translated !== $key ? $translated : $value;
    }
}
