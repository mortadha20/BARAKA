<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\BasketRequest;
use App\Entity\Basket;
use App\Entity\Business;
use App\Entity\PickupSlot;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class BasketService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function create(Business $business, BasketRequest $request): Basket
    {
        $basket = new Basket();
        $basket->setBusiness($business);
        $this->apply($basket, $request);
        $this->entityManager->persist($basket);
        $this->entityManager->flush();

        return $basket;
    }

    public function update(Basket $basket, BasketRequest $request): Basket
    {
        $this->apply($basket, $request);
        $this->entityManager->flush();

        return $basket;
    }

    private function apply(Basket $basket, BasketRequest $request): void
    {
        $start = $this->parseDate((string) $request->pickupStart, 'pickupStart');
        $end = $this->parseDate((string) $request->pickupEnd, 'pickupEnd');
        if ($end <= $start) {
            throw new BadRequestHttpException('Pickup end must be after pickup start.');
        }

        $total = (int) $request->quantityTotal;
        $available = null === $basket->getId() ? $total : min($total, $basket->getQuantityAvailable());

        $basket->setTitle((string) $request->title)
            ->setDescription($request->description)
            ->setOriginalPrice((int) $request->originalPrice)
            ->setPrice((int) $request->price)
            ->setQuantityTotal($total)
            ->setQuantityAvailable($available)
            ->setPickupStart($start)
            ->setPickupEnd($end)
            ->setIsActive($request->isActive)
            ->setImagePath($this->safeImagePath($request->imagePath))
            ->touch();

        $basket->clearSlots();
        foreach ($request->slots as $slotData) {
            $slotStart = $this->parseDate((string) ($slotData['startsAt'] ?? ''), 'slot.startsAt');
            $slotEnd = $this->parseDate((string) ($slotData['endsAt'] ?? ''), 'slot.endsAt');
            $capacity = (int) ($slotData['capacity'] ?? $total);
            if ($slotEnd <= $slotStart || $capacity < 1 || $slotStart < $start || $slotEnd > $end) {
                throw new BadRequestHttpException('Invalid pickup slot.');
            }

            $slot = new PickupSlot();
            $slot->setStartsAt($slotStart)
                ->setEndsAt($slotEnd)
                ->setCapacity($capacity)
                ->setQuantityAvailable($capacity);
            $basket->addSlot($slot);
        }
    }

    private function parseDate(string $value, string $field): \DateTimeImmutable
    {
        try {
            return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone('Africa/Tunis'));
        } catch (\Exception) {
            throw new BadRequestHttpException('Invalid date for '.$field.'.');
        }
    }

    private function safeImagePath(?string $path): ?string
    {
        if (null === $path || '' === $path) {
            return null;
        }
        if (!str_starts_with($path, '/uploads/') || str_contains($path, '..')) {
            throw new BadRequestHttpException('Images must be uploaded through the platform.');
        }

        return $path;
    }
}
