# Upgrade Guide

## Upgrading from `v1.x` to `v2.0`

Basic Phase 1 usage (`new ZatcaQr(...)`, `tlvString()`, `toBase64()`, and `image()->saveToFile(...)`) remains supported, but `v2.0` introduces dependency updates and stricter runtime validation.

### 1. Update PHP & Composer Dependencies

`v2.0` requires **PHP `8.2+`** (PHP 8.1 is EOL).

```bash
composer require tecfinite/zatca-qr:^2.0
```

`endroid/qr-code` has been upgraded from `^4.7` to `^5.0`. If your application explicitly requires `endroid/qr-code:^4.x`, upgrade it to `^5.0`.

> Generating PNG or WebP QR images requires `ext-gd`. If you do not have `ext-gd` installed, use `$qr->toSvg()` instead.

### 2. Audit Input Data & Tests for Strict Validation

All tag constructors now throw `Tecfinite\ZatcaQr\Exception\InvalidTagValueException` instead of silently encoding invalid payloads:

- **`SellerTag`**: must be valid UTF-8, non-empty, and `<= 255` bytes (~127 Arabic characters).
- **`VatRegistrationNumberTag`**: must be a 15-digit Saudi VAT number starting and ending with `3` (`/^\d{15}$/` matching `/^3\d{13}3$/`). Update any placeholder/test values such as `'1234567890'`.
- **`TimestampTag`**: must be a `DateTimeInterface`, `'now'`, or a valid parseable date string. When using `'now'`, the format is now `DateTimeInterface::ATOM` (`+03:00`) instead of `DateTimeInterface::ISO8601` (`+0300`).
- **`InvoiceTotalTag` / `VatTotalTag`**: must be non-negative numeric values (`int`, `float`, or numeric string).

### 3. Update QR Generation Error Handling

`Generator::build()` and `ZatcaQr::image()` now always return `Endroid\QrCode\Writer\Result\ResultInterface` and throw `Tecfinite\ZatcaQr\Exception\QrGenerationException` on failure instead of returning `false`.

Before:
```php
$result = $qr->image();
if ($result === false) {
    // handle error
}
```

After:
```php
use Tecfinite\ZatcaQr\Exception\QrGenerationException;

try {
    $result = $qr->image();
} catch (QrGenerationException $e) {
    // handle error
}
```

### 4. Optional Modernization

- Use `ZatcaQr::make(...)` to avoid importing individual tag classes.
- Pass optional Phase 2 fields (`invoiceHash`, `ecdsaSignature`, `ecdsaPublicKey`, `ecdsaStampSignature`).
- Use `ZatcaQr::decodeTlv($base64)` or `ZatcaQr::fromBase64($base64)` to inspect existing payloads.
- Use `$qr->toDataUri()`, `$qr->toPng()`, or `$qr->toSvg()` for common output formats.
