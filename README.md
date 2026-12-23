# ZATCA QR Code Generator

[![Latest Version on Packagist](https://img.shields.io/packagist/v/tecfinite/zatca-qr.svg?style=flat-square)](https://packagist.org/packages/tecfinite/zatca-qr)
[![Total Downloads](https://img.shields.io/packagist/dt/tecfinite/zatca-qr.svg?style=flat-square)](https://packagist.org/packages/tecfinite/zatca-qr)
[![Tests](https://github.com/tecfinite/zatca-qr/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/tecfinite/zatca-qr/actions/workflows/ci.yml)
[<img width="42" src="https://www.tecfinite.com/assets/img/tfnt-logo.svg" />](https://tecfinite.com)

A PHP library to generate and decode ZATCA (KSA e-invoice) Phase 1 and Phase 2 TLV payloads and QR code images.

## Installation

```bash
composer require tecfinite/zatca-qr
```

> **Note:** Generating PNG or WebP QR images requires the `ext-gd` PHP extension. SVG output and TLV/Base64 encoding/decoding require no extra extensions.

## Usage

### Quick Start (Phase 1)

```php
use Tecfinite\ZatcaQr\ZatcaQr;

$qr = ZatcaQr::make(
    seller: 'Bobs Records',
    vatRegistrationNumber: '310122393500003',
    timestamp: '2022-04-25T15:30:00Z', // or 'now' or a DateTimeInterface instance
    invoiceTotal: 1000.00,
    vatTotal: 150.00,
);

$hexTlv = $qr->tlvString();
$base64 = $qr->toBase64();
$dataUri = $qr->toDataUri();
$png = $qr->toPng(size: 300, margin: 4);
$svg = $qr->toSvg(size: 300, margin: 4);

// Or access the endroid/qr-code ResultInterface directly:
$qr->image(size: 300, margin: 4)->saveToFile(__DIR__ . '/qr.png');
```

### Phase 2 (Integration Phase)

Pass the optional Phase 2 fields (`invoiceHash`, `ecdsaSignature`, `ecdsaPublicKey`, and `ecdsaStampSignature`):

```php
use Tecfinite\ZatcaQr\ZatcaQr;

$qr = ZatcaQr::make(
    seller: 'Bobs Records',
    vatRegistrationNumber: '310122393500003',
    timestamp: new DateTimeImmutable('now', new DateTimeZone('Asia/Riyadh')),
    invoiceTotal: '1000.00',
    vatTotal: '150.00',
    invoiceHash: $invoiceHash,
    ecdsaSignature: $ecdsaSignature,
    ecdsaPublicKey: $ecdsaPublicKey,
    ecdsaStampSignature: $ecdsaStampSignature,
);
```

### Explicit Tag Classes

```php
use Tecfinite\ZatcaQr\Tag\InvoiceTotalTag;
use Tecfinite\ZatcaQr\Tag\SellerTag;
use Tecfinite\ZatcaQr\Tag\TimestampTag;
use Tecfinite\ZatcaQr\Tag\VatRegistrationNumberTag;
use Tecfinite\ZatcaQr\Tag\VatTotalTag;
use Tecfinite\ZatcaQr\ZatcaQr;

$qr = new ZatcaQr(
    new SellerTag('Bobs Records'),
    new VatRegistrationNumberTag('310122393500003'),
    new TimestampTag('2022-04-25T15:30:00Z'),
    new InvoiceTotalTag('1000.00'),
    new VatTotalTag('150.00'),
);
```

### Decoding Base64 TLV

```php
use Tecfinite\ZatcaQr\ZatcaQr;

$tags = ZatcaQr::decodeTlv($base64); // array<int, string>
$qr = ZatcaQr::fromBase64($base64);  // ZatcaQr instance
```

## Testing & Quality

```bash
composer test
composer analyse
composer format-check
```

## Upgrading

Please see [UPGRADE](UPGRADE.md) for instructions on upgrading from `v1.x` to `v2.0`.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Tecfinite](https://tecfinite.com)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
