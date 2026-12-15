<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Payment;
use App\Entity\Reservation;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;
use App\Enum\ReservationStatus;
use App\Service\Payment\PaymentGatewayInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class PaymentService
{
    /** @param iterable<PaymentGatewayInterface> $gateways */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AuditLogger $audit,
        #[AutowireIterator('app.payment_gateway')] private readonly iterable $gateways,
    ) {
    }

    public function createForReservation(Reservation $reservation): Payment
    {
        $payment = new Payment();
        $payment->setReservation($reservation)
            ->setReference('PAY-'.strtoupper(bin2hex(random_bytes(10))))
            ->setAmount($reservation->getTotalAmount())
            ->setMethod($reservation->getPaymentMethod());

        $gateway = $this->gatewayFor($reservation->getPaymentMethod());
        $result = $gateway->initiate($payment);
        $payment->setStatus($result['status'])
            ->setGatewayReference($result['reference']);

        $this->entityManager->persist($payment);
        $reservation->setPayment($payment);

        return $payment;
    }

    /** @param array<string, mixed> $payload */
    public function handleWebhook(string $gatewayName, string $rawBody, string $signature, array $payload): Payment
    {
        $gateway = $this->gatewayByName($gatewayName);
        if (!$gateway->verifyWebhook($rawBody, $signature, $payload)) {
            $this->audit->record('payment.webhook.rejected', 'Payment', isset($payload['paymentReference']) && \is_string($payload['paymentReference']) ? substr($payload['paymentReference'], 0, 64) : null, ['gateway' => $gatewayName]);
            throw new BadRequestHttpException('Invalid webhook signature.');
        }

        $reference = (string) ($payload['paymentReference'] ?? '');
        $payment = $this->entityManager->getRepository(Payment::class)->findOneBy(['reference' => $reference]);
        if (!$payment instanceof Payment) {
            throw new BadRequestHttpException('Unknown payment reference.');
        }

        if (\array_key_exists('amount', $payload) && (int) $payload['amount'] !== $payment->getAmount()) {
            throw new BadRequestHttpException('Payment amount mismatch.');
        }

        $status = $gateway->statusFromWebhook($payload);
        if (null === $status) {
            throw new BadRequestHttpException('Unsupported payment status.');
        }

        if ($payment->getStatus() === $status) {
            return $payment;
        }
        if (PaymentStatus::Refunded === $payment->getStatus() || (PaymentStatus::Paid === $payment->getStatus() && PaymentStatus::Failed === $status)) {
            throw new BadRequestHttpException('Invalid payment status transition.');
        }

        $payment->setStatus($status)
            ->setWebhookSignature($signature);
        $reservation = $payment->getReservation();

        if (PaymentStatus::Paid === $status) {
            if (ReservationStatus::Pending === $reservation->getStatus()) {
                $reservation->setStatus(ReservationStatus::Confirmed);
            }
            if ($reservation->getStatus()->canTransitionTo(ReservationStatus::Paid)) {
                $reservation->setStatus(ReservationStatus::Paid);
            }
        } elseif (PaymentStatus::Failed === $status && $reservation->getStatus()->canTransitionTo(ReservationStatus::Cancelled)) {
            $reservation->setStatus(ReservationStatus::Cancelled);
        } elseif (PaymentStatus::Refunded === $status && $reservation->getStatus()->canTransitionTo(ReservationStatus::Refunded)) {
            $reservation->setStatus(ReservationStatus::Refunded);
        }

        $this->entityManager->flush();
        $this->audit->record('payment.webhook.processed', 'Payment', $payment->getReference(), ['status' => $status->value]);

        return $payment;
    }

    /** @return list<string> */
    public function supportedMethods(): array
    {
        return array_map(
            static fn (PaymentGatewayInterface $gateway): string => $gateway->supports(PaymentMethod::CashOnPickup) ? 'CASH_ON_PICKUP' : 'SANDBOX_CARD',
            iterator_to_array($this->gateways),
        );
    }

    private function gatewayFor(PaymentMethod $method): PaymentGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->supports($method)) {
                return $gateway;
            }
        }

        throw new \LogicException('No payment gateway supports '.$method->value);
    }

    private function gatewayByName(string $name): PaymentGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway instanceof Payment\SandboxCardGateway && 'sandbox' === $name) {
                return $gateway;
            }
        }

        throw new BadRequestHttpException('Unknown payment gateway.');
    }
}
