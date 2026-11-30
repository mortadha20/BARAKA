<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\ReservationRequest;
use App\Entity\Basket;
use App\Entity\Notification;
use App\Entity\PickupSlot;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\PaymentMethod;
use App\Enum\ReservationStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PaymentService $paymentService,
        private readonly MailerService $mailer,
        private readonly AuditLogger $audit,
    ) {
    }

    public function create(User $user, ReservationRequest $request): Reservation
    {
        $basket = $this->entityManager->find(Basket::class, (int) $request->basketId);
        if (!$basket instanceof Basket) {
            throw new BadRequestHttpException('This basket does not exist.');
        }

        $business = $basket->getBusiness();
        if (!$basket->isReservableAt(new \DateTimeImmutable()) || !$business->isActive() || !$business->isVerified()) {
            throw new ConflictHttpException('This basket is no longer available.');
        }

        $quantity = (int) $request->quantity;
        if ($quantity < 1 || $quantity > 6) {
            throw new BadRequestHttpException('Quantity must be between 1 and 6.');
        }

        $slot = $this->resolveSlot($basket, $request->pickupSlotId, $quantity);

        $reservation = $this->entityManager->wrapInTransaction(function () use ($user, $basket, $slot, $quantity, $request): Reservation {
            $now = new \DateTimeImmutable();
            $basketUpdates = $this->entityManager->createQuery(
                'UPDATE App\Entity\Basket b SET b.quantityAvailable = b.quantityAvailable - :q
                 WHERE b.id = :id AND b.quantityAvailable >= :q AND b.isActive = true AND b.pickupEnd > :now'
            )->setParameter('q', $quantity)
                ->setParameter('id', $basket->getId())
                ->setParameter('now', $now)
                ->execute();

            if (1 !== $basketUpdates) {
                throw new ConflictHttpException('Stock changed while reserving. Please try again.');
            }

            if (null !== $slot) {
                $slotUpdates = $this->entityManager->createQuery(
                    'UPDATE App\Entity\PickupSlot s SET s.quantityAvailable = s.quantityAvailable - :q
                     WHERE s.id = :id AND s.quantityAvailable >= :q'
                )->setParameter('q', $quantity)
                    ->setParameter('id', $slot->getId())
                    ->execute();
                if (1 !== $slotUpdates) {
                    throw new ConflictHttpException('This pickup slot is full. Please choose another slot.');
                }
            }

            $this->entityManager->refresh($basket);
            if (null !== $slot) {
                $this->entityManager->refresh($slot);
            }

            $reservation = new Reservation();
            $reservation->setUser($user)
                ->setBasket($basket)
                ->setSlot($slot)
                ->setQuantity($quantity)
                ->setUnitPrice($basket->getPrice())
                ->setTotalAmount($basket->getPrice() * $quantity)
                ->setCustomerName($request->customerName)
                ->setCustomerCity($request->customerCity)
                ->setCustomerPhone($request->customerPhone)
                ->setReference($this->generateReference())
                ->setPickupCode(str_pad((string) random_int(0, 999999), 6, '0', \STR_PAD_LEFT))
                ->setPaymentMethod(PaymentMethod::from($request->paymentMethod))
                ->setPickupStart($slot?->getStartsAt() ?? $basket->getPickupStart())
                ->setPickupEnd($slot?->getEndsAt() ?? $basket->getPickupEnd())
                ->setExpiresAt($basket->getPickupEnd())
                ->setStatus($reservation->getPaymentMethod()->requiresOnlineConfirmation()
                    ? ReservationStatus::Pending
                    : ReservationStatus::Confirmed);

            $this->paymentService->createForReservation($reservation);
            $this->entityManager->persist($reservation);
            $this->entityManager->flush();

            $this->notify($user, 'Réservation confirmée', 'Votre panier '.$reservation->getReference().' est réservé.');
            $this->audit->record('reservation.created', 'Reservation', $reservation->getReference(), [
                'basketId' => $basket->getId(), 'quantity' => $quantity,
            ]);

            return $reservation;
        });

        \assert($reservation instanceof Reservation);
        $this->mailer->sendReservationConfirmed($reservation);

        return $reservation;
    }

    public function cancel(Reservation $reservation, User $user): void
    {
        if (!$reservation->belongsTo($user)) {
            throw new ConflictHttpException('You cannot cancel this reservation.');
        }

        if (!\in_array($reservation->getStatus(), [ReservationStatus::Pending, ReservationStatus::Confirmed, ReservationStatus::Paid], true)) {
            throw new ConflictHttpException('This reservation can no longer be cancelled.');
        }

        $this->entityManager->wrapInTransaction(function () use ($reservation): void {
            $this->restoreStock($reservation);
            $reservation->setStatus(ReservationStatus::Cancelled);

            $payment = $reservation->getPayment();
            if (null !== $payment && $payment->getStatus()->value === 'PAID') {
                $payment->setStatus(\App\Enum\PaymentStatus::Refunded);
            }

            $this->entityManager->flush();
            $this->notify($reservation->getUser(), 'Réservation annulée', 'Votre réservation '.$reservation->getReference().' a été annulée.');
            $this->audit->record('reservation.cancelled', 'Reservation', $reservation->getReference());
        });
    }

    public function transition(Reservation $reservation, ReservationStatus $target): void
    {
        if (!$reservation->getStatus()->canTransitionTo($target)) {
            throw new ConflictHttpException('Invalid reservation status transition.');
        }

        $reservation->setStatus($target);
        $this->entityManager->flush();
        $this->notify($reservation->getUser(), 'Mise à jour de votre réservation', 'Statut : '.$target->value);
        $this->audit->record('reservation.status', 'Reservation', $reservation->getReference(), ['status' => $target->value]);
    }

    public function expireOldReservations(): int
    {
        $now = new \DateTimeImmutable();
        $reservations = $this->entityManager->createQuery(
            'SELECT r FROM App\Entity\Reservation r WHERE r.status IN (:statuses) AND r.expiresAt < :now'
        )->setParameter('statuses', [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value])
            ->setParameter('now', $now)
            ->getResult();

        $count = 0;
        foreach ($reservations as $reservation) {
            if (!$reservation instanceof Reservation) {
                continue;
            }
            $this->restoreStock($reservation);
            $reservation->setStatus(ReservationStatus::Expired);
            $count++;
        }

        if ($count > 0) {
            $this->entityManager->flush();
            $this->audit->record('reservation.expired', 'Reservation', null, ['count' => $count]);
        }

        return $count;
    }

    private function restoreStock(Reservation $reservation): void
    {
        $this->entityManager->createQuery(
            'UPDATE App\Entity\Basket b SET b.quantityAvailable = b.quantityAvailable + :q WHERE b.id = :id'
        )->setParameter('q', $reservation->getQuantity())
            ->setParameter('id', $reservation->getBasket()->getId())
            ->execute();

        $slot = $reservation->getSlot();
        if (null !== $slot) {
            $this->entityManager->createQuery(
                'UPDATE App\Entity\PickupSlot s SET s.quantityAvailable = s.quantityAvailable + :q WHERE s.id = :id'
            )->setParameter('q', $reservation->getQuantity())
                ->setParameter('id', $slot->getId())
                ->execute();
        }
    }

    private function resolveSlot(Basket $basket, mixed $slotId, int $quantity): ?PickupSlot
    {
        if (null === $slotId || '' === $slotId) {
            $slot = $basket->getBestSlot();

            return null !== $slot && $slot->getQuantityAvailable() >= $quantity ? $slot : null;
        }

        $slot = $this->entityManager->find(PickupSlot::class, (int) $slotId);
        if (!$slot instanceof PickupSlot || $slot->getBasket()->getId() !== $basket->getId()) {
            throw new BadRequestHttpException('This pickup slot does not belong to the selected basket.');
        }
        if ($slot->getQuantityAvailable() < $quantity) {
            throw new ConflictHttpException('Not enough places in this pickup slot.');
        }

        return $slot;
    }

    private function notify(User $user, string $title, string $body): void
    {
        $notification = new Notification();
        $notification->setUser($user)->setTitle($title)->setBody($body)->setType('RESERVATION');
        $this->entityManager->persist($notification);
    }

    private function generateReference(): string
    {
        return 'BRK-'.(new \DateTimeImmutable())->format('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
    }
}
