<?php

declare(strict_types=1);

namespace Tecfinite\ZatcaQr\Tag;

enum TagId: int
{
    case Seller = 1;
    case VatRegistrationNumber = 2;
    case Timestamp = 3;
    case InvoiceTotal = 4;
    case VatTotal = 5;
    case InvoiceHash = 6;
    case EcdsaSignature = 7;
    case EcdsaPublicKey = 8;
    case EcdsaStampSignature = 9;
}
