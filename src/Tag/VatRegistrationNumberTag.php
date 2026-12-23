<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;

class VatRegistrationNumberTag extends Tag
{
    public function __construct(string $value)
    {
        $trimmed = trim($value);
        if (preg_match('/^3\d{13}3$/', $trimmed) !== 1) {
            throw new InvalidTagValueException(
                sprintf('VAT registration number must be 15 digits starting and ending with 3, got "%s".', $value)
            );
        }

        parent::__construct(TagId::VatRegistrationNumber->value, $trimmed);
    }
}
