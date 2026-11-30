<?php

declare(strict_types=1);

namespace App\Service\Payment;

use App\Entity\Payment;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Deterministic sandbox adapter. It never contacts a third-party provider.
 * A real Tunisian gateway can be added by implementing PaymentGatewayInterface
 * and registering it as a tagged service, without touching reservation logic.
 */
final class SandboxCardGateway implements PaymentGatewayInterface
{
    public function __construct(
        #[Autowire('%env(PAYMENT_WEBHOOK_SECRET)%')] private readonly string $webhookSecret,
    ) {
    }

    public function supports(PaymentMethod $method): bool
    {
        return PaymentMethod::SandboxCard === $method;
    }

    public function initiate(Payment $payment): array
    {
        return [
            'status' => PaymentStatus::Pending,
            'reference' => $payment->getReference(),
            'message' => 'Paiement sandbox en attente de confirmation webhook.',
        ];
    }

    public function verifyWebhook(string $rawBody, string $signature, array $payload): bool
    {
        $expected = hash_hmac('sha256', $rawBody, $this->webhookSecret);

        return hash_equals($expected, $signature);
    }

    public function statusFromWebhook(array $payload): ?PaymentStatus
    {
        return match ($payload['status'] ?? null) {
            'paid', 'succeeded' => PaymentStatus::Paid,
            'failed' => PaymentStatus::Failed,
            'refunded' => PaymentStatus::Refunded,
            default => null,
        };
    }
}
