<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;

class InvoiceHashTag extends Tag
{
    public function __construct(string $value)
    {
        if ($value === '') {
            throw new InvalidTagValueException('Invoice hash cannot be empty.');
        }

        parent::__construct(TagId::InvoiceHash->value, $value);
    }
}
