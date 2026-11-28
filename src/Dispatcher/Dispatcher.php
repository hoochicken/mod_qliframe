<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qliframe\Site\Dispatcher;

use Hoochicken\Module\Qliframe\Site\Helper\QliframeHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Shows an iframe only after the visitor's consent (0 to 3 clicks, or "PITA" with a confirm per line).
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    public const RESET_FIELD = 'qliframe_reset_cache';

    protected function getLayoutData(): array|false
    {
        $data = parent::getLayoutData();
        /** @var Registry $params */
        $params = $data['params'];

        // nothing to show without url
        if ('' === trim((string) $params->get('iframe_url', ''))) {
            return false;
        }

        /** @var QliframeHelper $helper */
        $helper = $this->getHelperFactory()->getHelper('QliframeHelper');

        // button "Reset cache" of the layout (a plain POST form)
        if ('POST' === $this->input->getMethod() && $this->input->post->getBool(self::RESET_FIELD, false)) {
            $helper->consentCache($this->app)?->forget();
        }

        $variables = $helper->getLayoutVariables($params, $this->app);
        $this->addAssets($variables['iframe_height']);

        return array_merge($data, $variables);
    }

    private function addAssets(int $height): void
    {
        $document = $this->app->getDocument();
        $wa = $document->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('mod_qliframe');
        $wa->useStyle('mod_qliframe')->useScript('mod_qliframe');
        if (0 < $height) {
            $wa->addInlineStyle(\sprintf('.qliframe iframe {height:%dpx;}', $height));
        }
        $document->addScriptOptions('mod_qliframe', [
            'ajaxUrl' => Uri::base(true) . '/index.php?option=com_ajax&module=qliframe&format=json',
        ]);
    }
}
