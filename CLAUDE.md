# mod_qliframe – notes for Claude

Site module: shows an iframe only after the visitor's consent (param `clicksolution` 0/1/2/3/100 = PITA).
User documentation: `README.md`, history: `CHANGELOG.md`.

## Structure

- Joomla 6 module: `services/provider.php` (ModuleDispatcherFactory + HelperFactory + Module), namespace
  `Hoochicken\Module\Qliframe` (classes in `…\Site\…`).
- `src/Dispatcher/Dispatcher.php`: no output without `iframe_url`; POST field `qliframe_reset_cache` forgets the
  cached consents; assets from `media/joomla.asset.json` (`mod_qliframe` style + script, script depends on `core`),
  inline height style, script option `mod_qliframe.ajaxUrl`.
- `src/Helper/QliframeHelper.php`: `getLayoutVariables()` – the variable names of 1.x, template overrides on other
  sites (asg, barrierefrei, anmeldung) build `$onclick` themselves from them; com_ajax endpoints
  `recieveQliframeAjax()` (typo kept, JS calls it) and `resetQliframeCacheAjax()`.
- `src/Helper/ConsentCache.php`: consented domains (scheme + host) in the Joomla session, key `mod_qliframe.domains`.
- `src/Helper/LayoutValues.php`: pure PHP – click solution, texts, image url, `onclick` (JS strings via
  `json_encode` with HEX flags: safe inside a double-quoted attribute).
- `tmpl/default.php`: markup of 1.x, escaped.
- `media/js/script.js`: global functions `qliframeLoadIframe<N>ClickSolution(unique, url, attributes, scripts,
  confirmtext, pitatexts)` (names are used by overrides), consent sent with `fetch()` (no jQuery on J6).
- Param names are stored on sites – never rename them.

## Tests

```sh
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/modules/mod_qliframe webserver vendor/bin/phpunit
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/modules/mod_qliframe webserver vendor/bin/php-cs-fixer fix --dry-run --diff
docker.exe exec -e XDEBUG_MODE=off -w /var/www/html/modules/mod_qliframe webserver vendor/bin/rector process --dry-run
```

- `Package/PackageTest`: manifest ↔ files ↔ media ↔ asset registry, stored param names, version = `_jupdate` +
  CHANGELOG (Joomla `6\..*`), language keys, PHP lint.
- `Helper/LayoutValuesTest`, `Helper/ConsentCacheTest` (session stub), `Layout/DefaultLayoutTest` (renders the
  layout, checks via DOMXPath).

## Release

Version in `mod_qliframe.xml`, `_jupdate/mod_qliframe.xml`, `media/joomla.asset.json` (skill `joomla-version`),
CHANGELOG entry, then tag `vX.Y.Z` and push it (the update server downloads the tag archive).
