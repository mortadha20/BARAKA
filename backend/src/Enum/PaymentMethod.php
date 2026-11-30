<?php

declare(strict_types=1);

namespace App\Enum;

enum PaymentMethod: string
{
    case CashOnPickup = 'CASH_ON_PICKUP';
    case SandboxCard = 'SANDBOX_CARD';

    public function requiresOnlineConfirmation(): bool
    {
        return $this === self::SandboxCard;
    }
}
