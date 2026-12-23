<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

class VatTotalTag extends Tag
{
    public function __construct(int|float|string $value)
    {
        parent::__construct(TagId::VatTotal->value, self::normalizeAmount($value, 'VAT total'));
    }
}
