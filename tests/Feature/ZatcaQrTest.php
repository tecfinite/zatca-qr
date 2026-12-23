<?php

declare(strict_types=1);

use Endroid\QrCode\ErrorCorrectionLevel;
use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;
use Tecfinite\ZatcaQr\Exception\QrGenerationException;
use Tecfinite\ZatcaQr\Generator;
use Tecfinite\ZatcaQr\Tag\InvoiceTotalTag;
use Tecfinite\ZatcaQr\Tag\SellerTag;
use Tecfinite\ZatcaQr\Tag\TimestampTag;
use Tecfinite\ZatcaQr\Tag\VatRegistrationNumberTag;
use Tecfinite\ZatcaQr\Tag\VatTotalTag;
use Tecfinite\ZatcaQr\ZatcaQr;

it('matches the known ZATCA Phase 1 TLV and base64 test vector', function () {
    $qr = new ZatcaQr(
        new SellerTag('Bobs Records'),
        new VatRegistrationNumberTag('310122393500003'),
        new TimestampTag('2022-04-25T15:30:00Z'),
        new InvoiceTotalTag('1000.00'),
        new VatTotalTag('150.00'),
    );

    expect($qr->tlvString())
        ->toBe('010c426f6273205265636f726473020f3331303132323339333530303030330314323032322d30342d32355431353a33303a30305a0407313030302e303005063135302e3030')
        ->and($qr->toBase64())
        ->toBe('AQxCb2JzIFJlY29yZHMCDzMxMDEyMjM5MzUwMDAwMwMUMjAyMi0wNC0yNVQxNTozMDowMFoEBzEwMDAuMDAFBjE1MC4wMA==');
});

it('creates identical output via the make() factory', function () {
    $qr = ZatcaQr::make(
        seller: 'Bobs Records',
        vatRegistrationNumber: '310122393500003',
        timestamp: '2022-04-25T15:30:00Z',
        invoiceTotal: 1000,
        vatTotal: 150,
    );

    expect($qr->toBase64())
        ->toBe('AQxCb2JzIFJlY29yZHMCDzMxMDEyMjM5MzUwMDAwMwMUMjAyMi0wNC0yNVQxNTozMDowMFoEBzEwMDAuMDAFBjE1MC4wMA==');
});

it('encodes and decodes Arabic UTF-8 Phase 1 payloads cleanly', function () {
    $seller = 'مؤسسة تطبيق عنايتي الأولى لتقنية المعلومات';
    $qr = ZatcaQr::make(
        seller: $seller,
        vatRegistrationNumber: '311094110600003',
        timestamp: 'now',
        invoiceTotal: 1000.00,
        vatTotal: 150.00,
    );

    $decoded = ZatcaQr::decodeTlv($qr->toBase64());
    $roundTrip = ZatcaQr::fromBase64($qr->toBase64());

    expect($decoded[1])->toBe($seller)
        ->and($decoded[2])->toBe('311094110600003')
        ->and($decoded[4])->toBe('1000.00')
        ->and($decoded[5])->toBe('150.00')
        ->and($roundTrip->toBase64())->toBe($qr->toBase64());
});

it('encodes and decodes Phase 2 payloads with binary tags', function () {
    $hash = base64_encode(hash('sha256', '<Invoice/>', true));
    $sig = random_bytes(70);
    $pubKey = random_bytes(88);
    $stamp = random_bytes(71);

    $qr = ZatcaQr::make(
        seller: 'Bobs Records',
        vatRegistrationNumber: '310122393500003',
        timestamp: '2022-04-25T15:30:00Z',
        invoiceTotal: '1000.00',
        vatTotal: '150.00',
        invoiceHash: $hash,
        ecdsaSignature: $sig,
        ecdsaPublicKey: $pubKey,
        ecdsaStampSignature: $stamp,
    );

    $decoded = ZatcaQr::decodeTlv($qr->toBase64());
    $roundTrip = ZatcaQr::fromBase64($qr->toBase64());

    expect($qr->getTags())->toHaveCount(9)
        ->and($decoded[6])->toBe($hash)
        ->and($decoded[7])->toBe($sig)
        ->and($decoded[8])->toBe($pubKey)
        ->and($decoded[9])->toBe($stamp)
        ->and($roundTrip->toBase64())->toBe($qr->toBase64());
});

it('rejects invalid or truncated base64 TLV payloads', function (string $badPayload) {
    ZatcaQr::decodeTlv($badPayload);
})->with([
    'empty' => [''],
    'invalid base64' => ['!!!not-base64!!!'],
    'truncated header' => [base64_encode("\x01")],
    'truncated value' => [base64_encode("\x01\x05abc")],
])->throws(InvalidTagValueException::class);

it('rejects fromBase64 when required tags are missing', function () {
    $onlySeller = base64_encode(pack('CC', 1, 4) . 'Test');
    ZatcaQr::fromBase64($onlySeller);
})->throws(InvalidTagValueException::class);

it('generates valid PNG, SVG, and data URI QR codes', function () {
    $qr = ZatcaQr::make(
        seller: 'Bobs Records',
        vatRegistrationNumber: '310122393500003',
        timestamp: '2022-04-25T15:30:00Z',
        invoiceTotal: '1000.00',
        vatTotal: '150.00',
    );

    $png = $qr->toPng(size: 200, margin: 4, errorCorrectionLevel: ErrorCorrectionLevel::Medium);
    $svg = $qr->toSvg(size: 200, margin: 4);
    $dataUri = $qr->toDataUri();

    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n")
        ->and($svg)->toContain('<svg')
        ->and($dataUri)->toStartWith('data:image/png;base64,');
});

it('throws QrGenerationException for invalid generator dimensions', function () {
    new Generator('test', size: 0);
})->throws(QrGenerationException::class);

it('throws QrGenerationException for negative generator margin', function () {
    new Generator('test', size: 200, margin: -1);
})->throws(QrGenerationException::class);
