# Changelog

All notable changes to `zatca-qr` will be documented in this file.

## v2.0.0 - 2026-12-23

### Security
- Removed leaked commented-out Google Maps API key in `tests/ExampleTest.php` and committed test report artifact `build/report.junit.xml`.

### Added
- Support for ZATCA Phase 2 tags (`InvoiceHashTag`, `EcdsaSignatureTag`, `EcdsaPublicKeyTag`, `EcdsaStampSignatureTag`) and `RawTag`.
- `TagId` backed enum for ZATCA tag IDs.
- `InvalidTagValueException` and `QrGenerationException`.
- `ZatcaQr::make()` static factory method.
- `ZatcaQr::decodeTlv()` and `ZatcaQr::fromBase64()` decoding helpers.
- `ZatcaQr::toBinary()`, `ZatcaQr::getTags()`, `ZatcaQr::toDataUri()`, `ZatcaQr::toPng()`, and `ZatcaQr::toSvg()`.
- Configurable QR code size, margin, writer, and error correction level in `Generator` and `ZatcaQr`.
- Strict validation for seller name (UTF-8, non-empty), Saudi 15-digit VAT number, timestamp, and non-negative numeric invoice/VAT totals.
- `DateTimeInterface` support in `TimestampTag` and `int|float` support in amount tags.
- PHPStan (level 8), `.php-cs-fixer.dist.php`, and GitHub Actions CI workflow.
- Unit and feature Pest test suites covering Phase 1, Phase 2, decoding, validation, and QR rendering.

### Changed
- Raised minimum PHP version to `^8.2` (PHP 8.1 is EOL; `pestphp/pest` `v2.36.1` requires PHP `^8.2` to install patched `phpunit/phpunit` `10.5.63`).
- Upgraded `endroid/qr-code` to `^5.0` and `pestphp/pest` to `^2.36`.
- Removed `spatie/ray` from `require-dev` and `composer.lock` from version control.
- Replaced deprecated `utf8_decode()` / `mb_detect_encoding()` logic and removed undeclared `JetBrains\PhpStorm\Pure` attributes.
- Added `declare(strict_types=1);` and `readonly` properties across all source files.
- Switched default `TimestampTag('now')` format from `DateTimeInterface::ISO8601` to `DateTimeInterface::ATOM`.
- `Generator::build()` now throws `QrGenerationException` instead of swallowing exceptions and returning `false`.

### Fixed
- Fixed always-true hex padding condition in `Tag::hexTag()` that broke tag IDs `>= 16`.
- Added 255-byte TLV length validation to prevent silent payload corruption.
- Fixed `Tag::getLength()` to use `strlen($this->value)` directly.
- Fixed broken `README.md` usage example and `phpunit.xml` test suite name.

## v1.0.1
- Updated `composer.json` and `README.md`.

## v1.0.0
- Initial stable release.

## v1.0.0-beta
- Initial beta release.
