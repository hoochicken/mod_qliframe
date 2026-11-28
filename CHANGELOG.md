# Changelog

All notable changes to mod_qliframe. Versions follow [semver](https://semver.org/);
the version lives in `mod_qliframe.xml` and `_jupdate/mod_qliframe.xml`.

## [1.7.0] - 2026-11-28

### Changed
- `phpstan/phpstan` moved from `require` to `require-dev` in `composer.json` / `composer.lock`:
  it is a development tool, not a runtime package (`composer install --no-dev` now installs nothing).
