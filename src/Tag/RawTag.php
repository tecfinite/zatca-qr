<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

class RawTag extends Tag
{
    public function __construct(int $tag, string $value)
    {
        parent::__construct($tag, $value);
    }
}
