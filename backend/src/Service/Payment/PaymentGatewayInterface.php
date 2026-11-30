<?php

declare(strict_types=1);

namespace App\Service\Payment;

use App\Entity\Payment;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;

interface PaymentGatewayInterface
{
    public function supports(PaymentMethod $method): bool;

    /** @return array{status: PaymentStatus, reference: ?string, message: string} */
    public function initiate(Payment $payment): array;

    /** @param array<string, mixed> $payload */
    public function verifyWebhook(string $rawBody, string $signature, array $payload): bool;

    /** @param array<string, mixed> $payload */
    public function statusFromWebhook(array $payload): ?PaymentStatus;
}
