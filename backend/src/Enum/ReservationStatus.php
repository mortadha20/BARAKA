<?php

declare(strict_types=1);

namespace App\Enum;

enum ReservationStatus: string
{
    case Pending = 'PENDING';
    case Confirmed = 'CONFIRMED';
    case Paid = 'PAID';
    case ReadyForPickup = 'READY_FOR_PICKUP';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';
    case Expired = 'EXPIRED';
    case Refunded = 'REFUNDED';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled, self::Expired],
            self::Confirmed => [self::Paid, self::ReadyForPickup, self::Cancelled, self::Expired, self::Refunded],
            self::Paid => [self::ReadyForPickup, self::Completed, self::Refunded],
            self::ReadyForPickup => [self::Completed, self::Expired],
            self::Completed, self::Cancelled, self::Expired, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return \in_array($target, $this->allowedTransitions(), true);
    }
}
