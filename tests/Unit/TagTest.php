<?php

declare(strict_types=1);

use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;
use Tecfinite\ZatcaQr\Tag\EcdsaPublicKeyTag;
use Tecfinite\ZatcaQr\Tag\EcdsaSignatureTag;
use Tecfinite\ZatcaQr\Tag\EcdsaStampSignatureTag;
use Tecfinite\ZatcaQr\Tag\InvoiceHashTag;
use Tecfinite\ZatcaQr\Tag\InvoiceTotalTag;
use Tecfinite\ZatcaQr\Tag\RawTag;
use Tecfinite\ZatcaQr\Tag\SellerTag;
use Tecfinite\ZatcaQr\Tag\TimestampTag;
use Tecfinite\ZatcaQr\Tag\VatRegistrationNumberTag;
use Tecfinite\ZatcaQr\Tag\VatTotalTag;

it('pads single and multi-digit hex tag ids properly', function () {
    $tag1 = new RawTag(1, 'A');
    $tag16 = new RawTag(16, 'A');
    $tag255 = new RawTag(255, 'A');

    expect($tag1->hexTag())->toBe('01')
        ->and($tag16->hexTag())->toBe('10')
        ->and($tag255->hexTag())->toBe('ff')
        ->and((string) $tag16)->toBe('100141');
});

it('calculates byte length correctly for multibyte UTF-8 Arabic text', function () {
    $arabic = 'مؤسسة تطبيق عنايتي';
    $tag = new SellerTag($arabic);

    expect($tag->getLength())->toBe(strlen($arabic))
        ->and($tag->toBinary())->toBe(pack('CC', 1, strlen($arabic)) . $arabic);
});

it('rejects tag values exceeding 255 bytes', function () {
    new SellerTag(str_repeat('a', 256));
})->throws(InvalidTagValueException::class);

it('rejects multibyte Arabic seller names exceeding 255 bytes', function () {
    new SellerTag(str_repeat('م', 128)); // 128 * 2 = 256 bytes
})->throws(InvalidTagValueException::class);

it('rejects invalid UTF-8 in seller name', function () {
    new SellerTag("\x80\x81");
})->throws(InvalidTagValueException::class);

it('rejects empty seller name', function () {
    new SellerTag('   ');
})->throws(InvalidTagValueException::class);

it('validates Saudi VAT registration number format', function (string $invalidVat) {
    new VatRegistrationNumberTag($invalidVat);
})->with([
    'too short' => ['31012239350003'],
    'too long' => ['3101223935000033'],
    'does not start with 3' => ['210122393500003'],
    'does not end with 3' => ['310122393500004'],
    'contains letters' => ['31012239350000A'],
])->throws(InvalidTagValueException::class);

it('accepts DateTimeInterface and now in TimestampTag using ATOM format', function () {
    $date = new DateTimeImmutable('2022-04-25 15:30:00', new DateTimeZone('UTC'));
    $fromObject = new TimestampTag($date);
    $fromNow = new TimestampTag('now');

    expect($fromObject->getValue())->toBe('2022-04-25T15:30:00+00:00')
        ->and($fromNow->getValue())->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+03:00$/');
});

it('rejects invalid timestamp strings', function (string $invalid) {
    new TimestampTag($invalid);
})->with(['', '   ', 'not-a-date'])->throws(InvalidTagValueException::class);

it('accepts int, float, and numeric string amounts', function () {
    expect((new InvoiceTotalTag(1000))->getValue())->toBe('1000.00')
        ->and((new InvoiceTotalTag(1000.5))->getValue())->toBe('1000.50')
        ->and((new InvoiceTotalTag('1000.00'))->getValue())->toBe('1000.00')
        ->and((new VatTotalTag(150))->getValue())->toBe('150.00')
        ->and((new VatTotalTag('0.00'))->getValue())->toBe('0.00');
});

it('rejects invalid or negative amounts', function (int|float|string $invalid) {
    new InvoiceTotalTag($invalid);
})->with(['abc', '', -10, -0.01])->throws(InvalidTagValueException::class);

it('supports raw binary values in Phase 2 tags', function () {
    $hash = hash('sha256', 'xml-invoice', true);
    $sig = random_bytes(70);
    $pubKey = random_bytes(88);
    $stamp = random_bytes(71);

    expect((new InvoiceHashTag($hash))->getTag())->toBe(6)
        ->and((new InvoiceHashTag($hash))->getValue())->toBe($hash)
        ->and((new EcdsaSignatureTag($sig))->getTag())->toBe(7)
        ->and((new EcdsaPublicKeyTag($pubKey))->getTag())->toBe(8)
        ->and((new EcdsaStampSignatureTag($stamp))->getTag())->toBe(9);
});
