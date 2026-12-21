# Changelog

Notable changes to Facebook & Instagram for Magento are recorded here.
Release notes start at version 1.7.1. Changes not yet included in a versioned
release are listed under Unreleased.

## Unreleased

### Added

- A root changelog for release notes.
- A root Apache 2.0 `LICENSE` file and copyright headers on Meta source files
  that previously lacked them ([#145]).

### Fixed

- Corrected the README license section to reference Apache 2.0 and the root
  `LICENSE` file ([#145]).

## 1.7.1

### Added

- Admin and `setup:upgrade` notices explaining that 1.7.1 is the last extension
  version supporting Magento versions below 2.4.5 ([#144]).

### Changed

- Restored explicit database queue routing for Meta logs, telemetry logs, and
  conversion events ([#144]).
- Added PHP 8.5 to the Composer dependency constraints for the BusinessExtension,
  Catalog, Conversion, Promotions, and Sales modules, retaining the existing
  PHP 8.1–8.4 ranges ([#144]).

### Upgrade notes

- Database queue transport requires `Magento_MysqlMq` to be enabled.
- Installations using the unreleased RabbitMQ/default-connection change must
  drain their broker backlogs before switching these consumers back to the
  database ([#144]).

[#144]: https://github.com/meta/meta-for-magento2/pull/144
[#145]: https://github.com/meta/meta-for-magento2/pull/145
