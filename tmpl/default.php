<?php

/**
 * @package        mod_qliframe
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @author         Mareike Riegel mareike.riegel@ql.de
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Hoochicken\Module\Qliframe\Site\Dispatcher\Dispatcher;
use Joomla\CMS\Language\Text;

/**
 * Variables (see QliframeHelper::getLayoutVariables(); template overrides of 1.x keep working):
 *
 * @var \stdClass $module
 * @var int       $clicksolution          0 = iframe at once, 1-3 = clicks, 100 = PITA
 * @var string    $iframe_url
 * @var string    $iframe_position        top | bottom
 * @var bool      $iframe_cache           show the "reset cache" button
 * @var ?string   $image                  url of the image button or null
 * @var string    $imageSrcAttribute      src="…" (escaped)
 * @var string    $infotext               HTML of the editor
 * @var bool      $infotextDisplay
 * @var string    $privacyReadText        HTML of the editor
 * @var bool      $privacybutton
 * @var string    $privacybuttonlabel
 * @var string    $privacylinkRoute
 * @var string    $iframebuttonDisabled   'disabled' | ''
 * @var string    $iframebuttonlabel
 * @var string    $onclick                JS call, safe inside a double-quoted attribute
 * @var string    $unique
 */

$e = static fn(?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$emptyClass = null === $image && 0 !== $clicksolution ? 'qliframe_empty' : '';
$label = $e(trim(strip_tags($iframebuttonlabel)));
$iframeWrapper = static function () use ($clicksolution, $image, $imageSrcAttribute, $iframebuttonDisabled, $onclick, $unique, $iframe_url, $emptyClass, $label, $e): void { ?>
    <div class="qliframe iframe_wrapper <?= $emptyClass ?>" id="qliframe_iframe_<?= $e($unique) ?>">
        <?php if (1 <= $clicksolution && null !== $image) : ?>
            <input <?= $iframebuttonDisabled ?> type="image" <?= $imageSrcAttribute ?> alt="<?= $label ?>" id="qliframe_button_image_<?= $e($unique) ?>" onclick="<?= $onclick ?>" class="qliframe_button" />
        <?php endif; ?>
        <?php if (0 === $clicksolution) : ?>
            <iframe id="qliframe_frame_<?= $e($unique) ?>" title="<?= $label ?>" src="<?= $e($iframe_url) ?>" class="qliframe" style="border:0;" allowfullscreen></iframe>
        <?php endif; ?>
    </div>
<?php };
?>
<div class="qliframe wrapper">
    <?php if ('top' === $iframe_position) {
        $iframeWrapper();
    } ?>

    <?php if ($infotextDisplay) : ?>
        <div class="info"><?= $infotext ?></div>
    <?php endif; ?>

    <?php if (3 <= $clicksolution) : ?>
        <div class="privacyReadText">
            <input type="checkbox" value="1" onchange="qliframeEnableButton('<?= $e($unique) ?>')" name="qliframe_readprivacy_<?= $e($unique) ?>" id="qliframe_readprivacy_<?= $e($unique) ?>"/>
            <label for="qliframe_readprivacy_<?= $e($unique) ?>"><?= $privacyReadText ?></label>
        </div>
    <?php endif; ?>
    <div class="buttons">
        <?php if ($privacybutton) : ?>
            <a class="btn btn-secondary privacy-button" href="<?= $e($privacylinkRoute) ?>" target="_blank" rel="noopener">
                <?= $e($privacybuttonlabel) ?>
            </a>
        <?php endif; ?>

        <?php if (1 <= $clicksolution) : ?>
            <button type="button" class="btn btn-secondary iframe-button qliframe_button" <?= $iframebuttonDisabled ?> id="qliframe_button_<?= $e($unique) ?>" onclick="<?= $onclick ?>">
                <?= $label ?>
            </button>
        <?php endif; ?>
    </div>

    <?php if ('bottom' === $iframe_position) {
        $iframeWrapper();
    } ?>

    <?php if ($iframe_cache) : ?>
        <form method="post">
            <input type="hidden" name="<?= Dispatcher::RESET_FIELD ?>" value="1">
            <button type="submit" class="btn btn-secondary iframe-button-cache-reset" id="qliframe_button_cachereset_<?= $e($unique) ?>">
                <?= Text::_('MOD_QLIFRAME_BTN_CACHERESET') ?>
            </button>
        </form>
    <?php endif; ?>
</div>
