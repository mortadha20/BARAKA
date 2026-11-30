<?php

declare(strict_types=1);

namespace App\Enum;

enum ReviewStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
}
