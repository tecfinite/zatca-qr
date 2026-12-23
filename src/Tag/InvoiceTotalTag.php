<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

class InvoiceTotalTag extends Tag
{
    public function __construct(int|float|string $value)
    {
        parent::__construct(TagId::InvoiceTotal->value, self::normalizeAmount($value, 'Invoice total'));
    }
}
