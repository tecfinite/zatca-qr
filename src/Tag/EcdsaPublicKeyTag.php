<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

use Tecfinite\ZatcaQr\Exception\InvalidTagValueException;

class EcdsaPublicKeyTag extends Tag
{
    public function __construct(string $value)
    {
        if ($value === '') {
            throw new InvalidTagValueException('ECDSA public key cannot be empty.');
        }

        parent::__construct(TagId::EcdsaPublicKey->value, $value);
    }
}
