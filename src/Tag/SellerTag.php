<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

class SellerTag extends Tag
{
    public function __construct(string $value)
    {
        self::assertValidUtf8($value, 'Seller name');
        self::assertNonEmpty($value, 'Seller name');

        parent::__construct(TagId::Seller->value, $value);
    }
}
