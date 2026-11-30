<?php

declare(strict_types=1);

namespace App\Service\Payment;

use App\Entity\Payment;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;

final class CashOnPickupGateway implements PaymentGatewayInterface
{
    public function supports(PaymentMethod $method): bool
    {
        return PaymentMethod::CashOnPickup === $method;
    }

    public function initiate(Payment $payment): array
    {
        return [
            'status' => PaymentStatus::Unpaid,
            'reference' => null,
            'message' => 'Payez au retrait, auprès du commerçant.',
        ];
    }

    public function verifyWebhook(string $rawBody, string $signature, array $payload): bool
    {
        return false;
    }

    public function statusFromWebhook(array $payload): ?PaymentStatus
    {
        return null;
    }
}
