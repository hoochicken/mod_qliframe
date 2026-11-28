# Changelog

All notable changes to mod_qliframe. Versions follow [semver](https://semver.org/);
the version lives in `mod_qliframe.xml` and `_jupdate/mod_qliframe.xml`.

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
