<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;

class EcdsaStampSignatureTag extends Tag
{
    public function __construct(string $value)
    {
        if ($value === '') {
            throw new InvalidTagValueException('ECDSA stamp signature cannot be empty.');
        }

        parent::__construct(TagId::EcdsaStampSignature->value, $value);
    }
}
