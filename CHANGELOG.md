# Changelog

All notable changes to this project are documented here ([Keep a Changelog](https://keepachangelog.com), [SemVer](https://semver.org)).

## [0.1.1] - 2026-12-27

### Changed
- `bin/build-extension` also reads `hitechcloud/sdk` installed from Packagist (code under `sdk/php/`).
- Dependencies (`hitechcloud/reseller`, `hitechcloud/sdk`) now come from Packagist; `composer require hitechcloud/paymenter-core` works.
- Release workflow registers/updates the package on Packagist.

## [0.1.0] - 2026-12-27

### Added
- BaseServer (Paymenter server extension), renewal listener, `hitechcloud:import` command, extension builder with bundled autoloader, shared test-suite.
