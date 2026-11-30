<?php

declare(strict_types=1);

namespace App\Tests\Enum;

use App\Enum\PaymentMethod;
use PHPUnit\Framework\TestCase;

final class PaymentMethodTest extends TestCase
{
    public function testOnlySandboxCardRequiresOnlineConfirmation(): void
    {
        self::assertTrue(PaymentMethod::SandboxCard->requiresOnlineConfirmation());
        self::assertFalse(PaymentMethod::CashOnPickup->requiresOnlineConfirmation());
    }

    public function testValuesAreStableForApiContracts(): void
    {
        self::assertSame('CASH_ON_PICKUP', PaymentMethod::CashOnPickup->value);
        self::assertSame('SANDBOX_CARD', PaymentMethod::SandboxCard->value);
    }
}
