<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;

abstract class Tag
{
    public const MIN_TAG_ID = 1;
    public const MAX_TAG_ID = 255;
    public const MAX_BYTE_LENGTH = 255;

    private readonly int $tag;
    private readonly string $value;

    public function __construct(int $tag, string $value)
    {
        if ($tag < self::MIN_TAG_ID || $tag > self::MAX_TAG_ID) {
            throw new InvalidTagValueException(
                sprintf('Tag ID must be between %d and %d, got %d.', self::MIN_TAG_ID, self::MAX_TAG_ID, $tag)
            );
        }

        $byteLength = strlen($value);
        if ($byteLength > self::MAX_BYTE_LENGTH) {
            throw new InvalidTagValueException(
                sprintf(
                    'Tag %d value exceeds maximum TLV byte length of %d bytes (got %d bytes).',
                    $tag,
                    self::MAX_BYTE_LENGTH,
                    $byteLength
                )
            );
        }

        $this->tag = $tag;
        $this->value = $value;
    }

    public function getTag(): int
    {
        return $this->tag;
    }

    public function getLength(): int
    {
        return strlen($this->value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function hexTag(): string
    {
        return sprintf('%02x', $this->tag);
    }

    public function hexLength(): string
    {
        return sprintf('%02x', $this->getLength());
    }

    public function hexValue(): string
    {
        return bin2hex($this->value);
    }

    public function toBinary(): string
    {
        return pack('CC', $this->tag, $this->getLength()) . $this->value;
    }

    public function __toString(): string
    {
        return $this->hexTag() . $this->hexLength() . $this->hexValue();
    }

    protected static function assertValidUtf8(string $value, string $label): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new InvalidTagValueException(sprintf('%s must be valid UTF-8.', $label));
        }
    }

    protected static function assertNonEmpty(string $value, string $label): void
    {
        if (trim($value) === '') {
            throw new InvalidTagValueException(sprintf('%s cannot be empty.', $label));
        }
    }

    protected static function normalizeAmount(int|float|string $value, string $label): string
    {
        if (is_int($value) || is_float($value)) {
            if (!is_finite((float) $value) || $value < 0) {
                throw new InvalidTagValueException(sprintf('%s must be a non-negative finite number.', $label));
            }

            return number_format((float) $value, 2, '.', '');
        }

        $trimmed = trim($value);
        if ($trimmed === '' || !is_numeric($trimmed)) {
            throw new InvalidTagValueException(sprintf('%s must be a valid numeric value, got "%s".', $label, $value));
        }

        if ((float) $trimmed < 0) {
            throw new InvalidTagValueException(sprintf('%s must be a non-negative amount, got "%s".', $label, $value));
        }

        return $trimmed;
    }
}
