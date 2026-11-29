# Changelog

All notable changes to mod_qliframe. Versions follow [semver](https://semver.org/);
the version lives in `mod_qliframe.xml`, `_jupdate/mod_qliframe.xml` and `media/joomla.asset.json`.

## [2.0.0] - 2026-11-29

Native Joomla 6 module: **Joomla 6 only, PHP 8.3+**. Every stored param keeps its name and value.

### Changed
- Rewritten as a Joomla 6 module: `services/provider.php`, namespace `Hoochicken\Module\Qliframe`,
  `src/Dispatcher/Dispatcher.php`, `src/Helper/QliframeHelper.php` (layout data + com_ajax),
  `src/Helper/ConsentCache.php` (session), `src/Helper/LayoutValues.php` (pure logic).
  Removed: `mod_qliframe.php`, `helper.php`, `php/` (`ModQliframeCachier`), all `index.html`.
- Assets via `media/joomla.asset.json` (style + deferred script `mod_qliframe`); the predefined button images
  moved to `media/mod_qliframe/images/`.
- Language files without tag prefix (`mod_qliframe.ini`), en-GB and de-DE with the same keys.
- Yes/no params use the switcher layout; "Iframe height" is a number field.
- Update server: Joomla `6\..*`, `php_minimum` 8.3.
- The layout gets the same variables as 1.x (template overrides keep working) plus `$onclick` and
  `$iframe_height`; `$clicksolution` is already 0 when the consent for the domain is cached. Overrides that
  call `ModQliframeCachier` must drop that call.
- The privacy button is a link (`<a class="btn … privacy-button" target="_blank">`) instead of a button with
  `window.open()`, and is only shown when a privacy menu item is chosen.

### Fixed
- Update server: the manifest pointed to the GitHub HTML page of `_jupdate/mod_qliframe.xml` instead of the raw file, so Joomla never found updates.
- Option "Cache": the consent was sent with `jQuery.ajax`, which Joomla 6 pages don't load – a JS error after
  every click, nothing was remembered. Now `fetch()` to an absolute com_ajax URL (also on SEF sub pages);
  3-click and PITA solutions remember the consent, too. The session is used through Joomla's session API
  instead of `$_SESSION`.
- Output escaped: iframe url, labels and the arguments of the `onclick` call (url, attributes, scripts,
  texts) – a `'` or `"` in a param broke the button, `&` made invalid HTML.
- "Scripts after click" with several lines: a newline broke the onclick JS, and only the last script
  was added; empty lines added a `<script src="">`.
- The iframe is created with the DOM (`src` set as attribute) instead of string replacement.
- Custom image: double slash in the url (`http://site//images/…`), `#joomlaImage://…` suffix of the media
  field not removed; "custom" without image showed a broken `custom.png`.
- Missing `qliframe_ajax.js` was requested on every page.
- Unknown click solution values ask once instead of calling a JS function that doesn't exist.
- Ids from `random_bytes()` instead of `uniqid()`.
- de-DE: broken line `MOD_QLIFRAME_PITA`, missing cache texts, typos.

## [1.7.0] - 2026-11-28

### Changed
- `phpstan/phpstan` moved from `require` to `require-dev` in `composer.json` / `composer.lock`:
  it is a development tool, not a runtime package (`composer install --no-dev` now installs nothing).
- Update server (`_jupdate/mod_qliframe.xml`) offered updates to Joomla `4.*` only; target platform is now
  `(4|5|6)\..*` (the module runs on Joomla 6.2).

### Fixed
- Manifest listed `<media folder="media">` (`css`, `js`), but the files lay in `css/` and `js/` at the root:
  they are moved to `media/css` and `media/js`, where the web asset manager loads them from
  (`media/mod_qliframe/…`), and no longer copied into the module folder.
- Manifest installs only runtime files: `README.md`, `_jupdate/`, the root `index.html` and the image source
  `images/iframe.xcf` are no longer installed; the duplicate `<languages>` block is gone (`language/` is
  installed with the module).
