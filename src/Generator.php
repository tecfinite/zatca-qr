<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\WriterInterface;
use Tecfinite\ZatcaQr\Exception\QrGenerationException;
use Throwable;

class Generator
{
    public function __construct(
        private readonly string $encodedTLV,
        private readonly int $size = 300,
        private readonly int $margin = 0,
        private readonly ErrorCorrectionLevel $errorCorrectionLevel = ErrorCorrectionLevel::High,
        private readonly ?WriterInterface $writer = null,
        private readonly RoundBlockSizeMode $roundBlockSizeMode = RoundBlockSizeMode::Margin,
    ) {
        if ($this->size <= 0) {
            throw new QrGenerationException(sprintf('QR code size must be positive, got %d.', $this->size));
        }

        if ($this->margin < 0) {
            throw new QrGenerationException(sprintf('QR code margin cannot be negative, got %d.', $this->margin));
        }
    }

    public function build(): ResultInterface
    {
        try {
            return Builder::create()
                ->writer($this->writer ?? new PngWriter())
                ->writerOptions([])
                ->data($this->encodedTLV)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel($this->errorCorrectionLevel)
                ->size($this->size)
                ->margin($this->margin)
                ->roundBlockSizeMode($this->roundBlockSizeMode)
                ->build();
        } catch (Throwable $e) {
            throw new QrGenerationException(
                sprintf('Failed to generate QR code: %s', $e->getMessage()),
                0,
                $e
            );
        }
    }

    public function toDataUri(): string
    {
        return $this->build()->getDataUri();
    }

    public function toString(): string
    {
        return $this->build()->getString();
    }
}
