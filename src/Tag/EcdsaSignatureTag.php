<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;

class EcdsaSignatureTag extends Tag
{
    public function __construct(string $value)
    {
        if ($value === '') {
            throw new InvalidTagValueException('ECDSA signature cannot be empty.');
        }

        parent::__construct(TagId::EcdsaSignature->value, $value);
    }
}
