<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr;

use DateTimeInterface;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\SvgWriter;
use Endroid\QrCode\Writer\WriterInterface;
use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;
use Tecfinite\ZatcaQr\Tag\EcdsaPublicKeyTag;
use Tecfinite\ZatcaQr\Tag\EcdsaSignatureTag;
use Tecfinite\ZatcaQr\Tag\EcdsaStampSignatureTag;
use Tecfinite\ZatcaQr\Tag\InvoiceHashTag;
use Tecfinite\ZatcaQr\Tag\InvoiceTotalTag;
use Tecfinite\ZatcaQr\Tag\SellerTag;
use Tecfinite\ZatcaQr\Tag\Tag;
use Tecfinite\ZatcaQr\Tag\TagId;
use Tecfinite\ZatcaQr\Tag\TimestampTag;
use Tecfinite\ZatcaQr\Tag\VatRegistrationNumberTag;
use Tecfinite\ZatcaQr\Tag\VatTotalTag;

class ZatcaQr
{
    public function __construct(
        private readonly SellerTag $seller,
        private readonly VatRegistrationNumberTag $vatRegistrationNumber,
        private readonly TimestampTag $timestampTag,
        private readonly InvoiceTotalTag $invoiceTotal,
        private readonly VatTotalTag $vatTotal,
        private readonly ?InvoiceHashTag $invoiceHash = null,
        private readonly ?EcdsaSignatureTag $ecdsaSignature = null,
        private readonly ?EcdsaPublicKeyTag $ecdsaPublicKey = null,
        private readonly ?EcdsaStampSignatureTag $ecdsaStampSignature = null,
    ) {
    }

    public static function make(
        string $seller,
        string $vatRegistrationNumber,
        DateTimeInterface|string $timestamp,
        int|float|string $invoiceTotal,
        int|float|string $vatTotal,
        ?string $invoiceHash = null,
        ?string $ecdsaSignature = null,
        ?string $ecdsaPublicKey = null,
        ?string $ecdsaStampSignature = null,
    ): self {
        return new self(
            new SellerTag($seller),
            new VatRegistrationNumberTag($vatRegistrationNumber),
            new TimestampTag($timestamp),
            new InvoiceTotalTag($invoiceTotal),
            new VatTotalTag($vatTotal),
            $invoiceHash !== null ? new InvoiceHashTag($invoiceHash) : null,
            $ecdsaSignature !== null ? new EcdsaSignatureTag($ecdsaSignature) : null,
            $ecdsaPublicKey !== null ? new EcdsaPublicKeyTag($ecdsaPublicKey) : null,
            $ecdsaStampSignature !== null ? new EcdsaStampSignatureTag($ecdsaStampSignature) : null,
        );
    }

    /**
     * Decode a base64-encoded ZATCA TLV string into an associative array of [tagId => rawValue].
     *
     * @return array<int, string>
     */
    public static function decodeTlv(string $base64): array
    {
        $binary = base64_decode($base64, true);
        if ($binary === false || $binary === '') {
            throw new InvalidTagValueException('Invalid base64 TLV payload.');
        }

        $tags = [];
        $offset = 0;
        $totalLength = strlen($binary);

        while ($offset < $totalLength) {
            if ($offset + 2 > $totalLength) {
                throw new InvalidTagValueException('Truncated TLV header in base64 payload.');
            }

            $tagId = ord($binary[$offset]);
            $valueLength = ord($binary[$offset + 1]);
            $offset += 2;

            if ($offset + $valueLength > $totalLength) {
                throw new InvalidTagValueException(
                    sprintf('Truncated TLV value for tag %d: expected %d bytes.', $tagId, $valueLength)
                );
            }

            $tags[$tagId] = substr($binary, $offset, $valueLength);
            $offset += $valueLength;
        }

        return $tags;
    }

    public static function fromBase64(string $base64): self
    {
        $decoded = self::decodeTlv($base64);

        foreach ([
            TagId::Seller,
            TagId::VatRegistrationNumber,
            TagId::Timestamp,
            TagId::InvoiceTotal,
            TagId::VatTotal,
        ] as $requiredTag) {
            if (!array_key_exists($requiredTag->value, $decoded)) {
                throw new InvalidTagValueException(
                    sprintf('Missing required ZATCA tag %d (%s) in base64 payload.', $requiredTag->value, $requiredTag->name)
                );
            }
        }

        return self::make(
            seller: $decoded[TagId::Seller->value],
            vatRegistrationNumber: $decoded[TagId::VatRegistrationNumber->value],
            timestamp: $decoded[TagId::Timestamp->value],
            invoiceTotal: $decoded[TagId::InvoiceTotal->value],
            vatTotal: $decoded[TagId::VatTotal->value],
            invoiceHash: $decoded[TagId::InvoiceHash->value] ?? null,
            ecdsaSignature: $decoded[TagId::EcdsaSignature->value] ?? null,
            ecdsaPublicKey: $decoded[TagId::EcdsaPublicKey->value] ?? null,
            ecdsaStampSignature: $decoded[TagId::EcdsaStampSignature->value] ?? null,
        );
    }

    /**
     * @return list<Tag>
     */
    public function getTags(): array
    {
        $tags = [
            $this->seller,
            $this->vatRegistrationNumber,
            $this->timestampTag,
            $this->invoiceTotal,
            $this->vatTotal,
            $this->invoiceHash,
            $this->ecdsaSignature,
            $this->ecdsaPublicKey,
            $this->ecdsaStampSignature,
        ];

        return array_values(array_filter($tags, static fn (?Tag $tag): bool => $tag !== null));
    }

    public function toBinary(): string
    {
        $binary = '';
        foreach ($this->getTags() as $tag) {
            $binary .= $tag->toBinary();
        }

        return $binary;
    }

    public function tlvString(): string
    {
        $hex = '';
        foreach ($this->getTags() as $tag) {
            $hex .= (string) $tag;
        }

        return $hex;
    }

    public function toBase64(): string
    {
        return base64_encode($this->toBinary());
    }

    public function image(
        int $size = 300,
        int $margin = 0,
        ?WriterInterface $writer = null,
        ErrorCorrectionLevel $errorCorrectionLevel = ErrorCorrectionLevel::High,
    ): ResultInterface {
        return (new Generator(
            encodedTLV: $this->toBase64(),
            size: $size,
            margin: $margin,
            errorCorrectionLevel: $errorCorrectionLevel,
            writer: $writer,
        ))->build();
    }

    public function toDataUri(
        int $size = 300,
        int $margin = 0,
        ?WriterInterface $writer = null,
        ErrorCorrectionLevel $errorCorrectionLevel = ErrorCorrectionLevel::High,
    ): string {
        return $this->image($size, $margin, $writer, $errorCorrectionLevel)->getDataUri();
    }

    public function toPng(
        int $size = 300,
        int $margin = 0,
        ErrorCorrectionLevel $errorCorrectionLevel = ErrorCorrectionLevel::High,
    ): string {
        return $this->image($size, $margin, new PngWriter(), $errorCorrectionLevel)->getString();
    }

    public function toSvg(
        int $size = 300,
        int $margin = 0,
        ErrorCorrectionLevel $errorCorrectionLevel = ErrorCorrectionLevel::High,
    ): string {
        return $this->image($size, $margin, new SvgWriter(), $errorCorrectionLevel)->getString();
    }
}
