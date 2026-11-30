<?php

declare(strict_types=1);

namespace App\Enum;

enum ContactStatus: string
{
    case Open = 'OPEN';
    case InProgress = 'IN_PROGRESS';
    case Closed = 'CLOSED';
}
