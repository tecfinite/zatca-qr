<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;

class TimestampTag extends Tag
{
    public function __construct(DateTimeInterface|string $value = 'now')
    {
        if ($value instanceof DateTimeInterface) {
            $formatted = $value->format(DateTimeInterface::ATOM);
        } elseif ($value === 'now') {
            $formatted = (new DateTimeImmutable('now', new DateTimeZone('Asia/Riyadh')))
                ->format(DateTimeInterface::ATOM);
        } else {
            $trimmed = trim($value);
            if ($trimmed === '') {
                throw new InvalidTagValueException('Timestamp cannot be empty.');
            }

            try {
                new DateTimeImmutable($trimmed);
            } catch (Exception $e) {
                throw new InvalidTagValueException(
                    sprintf('Invalid timestamp value "%s": %s', $value, $e->getMessage()),
                    0,
                    $e
                );
            }

            $formatted = $trimmed;
        }

        parent::__construct(TagId::Timestamp->value, $formatted);
    }
}
