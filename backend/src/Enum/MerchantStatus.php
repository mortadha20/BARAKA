<?php

declare(strict_types=1);

namespace App\Enum;

enum MerchantStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Suspended = 'SUSPENDED';
}
