<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\BasketRequest;
use App\DTO\BusinessRequest;
use App\Entity\Basket;
use App\Entity\Business;
use App\Entity\Merchant;
use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Service\BasketService;
use App\Service\ReservationService;
use App\Service\UploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class MerchantController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly BasketService $basketService,
        private readonly ReservationService $reservationService,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/merchant/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $merchant = $this->currentMerchant();

        return $this->apiJson([
            'id' => $merchant->getId(),
            'companyName' => $merchant->getCompanyName(),
            'status' => $merchant->getStatus()->value,
            'businesses' => $this->entityManager->getRepository(Business::class)->count(['merchant' => $merchant]),
        ]);
    }

    #[Route('/api/merchant/businesses', methods: ['GET'])]
    public function businesses(): JsonResponse
    {
        $businesses = $this->entityManager->getRepository(Business::class)->findBy(['merchant' => $this->currentMerchant()]);

        return $this->apiJson($businesses, 200, ['business:read']);
    }

    #[Route('/api/merchant/businesses', methods: ['POST'])]
    public function createBusiness(Request $request): JsonResponse
    {
        $dto = BusinessRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $business = new Business();
        $this->applyBusiness($business, $dto, $this->currentMerchant());
        $this->entityManager->persist($business);
        $this->entityManager->flush();

        return $this->apiJson($business, 201, ['business:read']);
    }

    #[Route('/api/merchant/businesses/{id<\d+>}', methods: ['PATCH'])]
    public function updateBusiness(int $id, Request $request): JsonResponse
    {
        $business = $this->ownedBusiness($id);
        $dto = BusinessRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $this->applyBusiness($business, $dto, $business->getMerchant());
        $this->entityManager->flush();

        return $this->apiJson($business, 200, ['business:read']);
    }

    #[Route('/api/merchant/baskets', methods: ['GET'])]
    public function baskets(): JsonResponse
    {
        $businesses = $this->entityManager->getRepository(Business::class)->findBy(['merchant' => $this->currentMerchant()]);
        $baskets = $this->entityManager->getRepository(Basket::class)->findBy(['business' => $businesses], ['createdAt' => 'DESC']);

        return $this->apiJson($baskets, 200, ['basket:read']);
    }

    #[Route('/api/merchant/baskets', methods: ['POST'])]
    public function createBasket(Request $request): JsonResponse
    {
        $dto = BasketRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $business = null === $dto->businessId
            ? $this->firstOwnedBusiness()
            : $this->ownedBusiness((int) $dto->businessId);
        $basket = $this->basketService->create($business, $dto);

        return $this->apiJson($basket, 201, ['basket:read']);
    }

    #[Route('/api/merchant/baskets/{id<\d+>}', methods: ['PATCH'])]
    public function updateBasket(int $id, Request $request): JsonResponse
    {
        $basket = $this->ownedBasket($id);
        $dto = BasketRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        return $this->apiJson($this->basketService->update($basket, $dto), 200, ['basket:read']);
    }

    #[Route('/api/merchant/baskets/{id<\d+>}', methods: ['DELETE'])]
    public function deactivateBasket(int $id): JsonResponse
    {
        $basket = $this->ownedBasket($id);
        $basket->setIsActive(false)->touch();
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Panier désactivé.']);
    }

    #[Route('/api/merchant/reservations', methods: ['GET'])]
    public function reservations(): JsonResponse
    {
        $businesses = $this->entityManager->getRepository(Business::class)->findBy(['merchant' => $this->currentMerchant()]);
        $qb = $this->entityManager->getRepository(Reservation::class)->createQueryBuilder('r')
            ->join('r.basket', 'b')
            ->addSelect('b')
            ->where('b.business IN (:businesses)')
            ->setParameter('businesses', $businesses)
            ->orderBy('r.createdAt', 'DESC');
        $reservations = $qb->getQuery()->getResult();

        return $this->apiJson($reservations, 200, ['reservation:read', 'reservation:basket', 'reservation:merchant', 'payment:read']);
    }

    #[Route('/api/merchant/reservations/{id<\d+>}/ready', methods: ['POST'])]
    public function markReady(int $id): JsonResponse
    {
        $reservation = $this->ownedReservation($id);
        $this->reservationService->transition($reservation, ReservationStatus::ReadyForPickup);

        return $this->apiJson(['message' => 'Panier prêt pour le retrait.']);
    }

    #[Route('/api/merchant/reservations/{id<\d+>}/complete', methods: ['POST'])]
    public function complete(int $id): JsonResponse
    {
        $reservation = $this->ownedReservation($id);
        $this->reservationService->transition($reservation, ReservationStatus::Completed);

        return $this->apiJson(['message' => 'Réservation finalisée.']);
    }

    #[Route('/api/merchant/stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        $merchant = $this->currentMerchant();
        $businesses = $this->entityManager->getRepository(Business::class)->findBy(['merchant' => $merchant]);
        $businessIds = array_map(static fn (Business $business): int => (int) $business->getId(), $businesses);
        if ([] === $businessIds) {
            return $this->apiJson(['revenue' => 0, 'reservations' => 0, 'mealsSaved' => 0, 'activeBaskets' => 0, 'averageRating' => 0]);
        }

        $revenue = $this->entityManager->createQuery(
            'SELECT COALESCE(SUM(p.amount), 0) FROM App\Entity\Payment p
             JOIN p.reservation r JOIN r.basket b
             WHERE b.business IN (:ids) AND p.status = :paid'
        )->setParameter('ids', $businessIds)->setParameter('paid', 'PAID')->getSingleScalarResult();

        $reservations = $this->entityManager->createQuery(
            'SELECT COUNT(r.id) FROM App\Entity\Reservation r JOIN r.basket b WHERE b.business IN (:ids)'
        )->setParameter('ids', $businessIds)->getSingleScalarResult();

        $mealsSaved = $this->entityManager->createQuery(
            'SELECT COALESCE(SUM(r.quantity), 0) FROM App\Entity\Reservation r JOIN r.basket b
             WHERE b.business IN (:ids) AND r.status IN (:statuses)'
        )->setParameter('ids', $businessIds)
            ->setParameter('statuses', [ReservationStatus::Completed->value, ReservationStatus::Paid->value, ReservationStatus::ReadyForPickup->value])
            ->getSingleScalarResult();

        $activeBaskets = $this->entityManager->createQuery(
            'SELECT COUNT(b.id) FROM App\Entity\Basket b WHERE b.business IN (:ids) AND b.isActive = true'
        )->setParameter('ids', $businessIds)->getSingleScalarResult();

        $ratings = array_map(static fn (Business $business): float => $business->getRatingAvg(), $businesses);
        $average = array_sum($ratings) / max(1, \count($ratings));

        return $this->apiJson([
            'revenue' => (int) $revenue,
            'reservations' => (int) $reservations,
            'mealsSaved' => (int) $mealsSaved,
            'activeBaskets' => (int) $activeBaskets,
            'averageRating' => round($average, 2),
        ]);
    }

    private function applyBusiness(Business $business, BusinessRequest $dto, Merchant $merchant): void
    {
        $category = $this->entityManager->find(\App\Entity\FoodCategory::class, (int) $dto->categoryId);
        $city = $this->entityManager->find(\App\Entity\City::class, (int) $dto->cityId);
        if (null === $category || null === $city) {
            throw new NotFoundHttpException('Category or city not found.');
        }

        $business->setMerchant($merchant)
            ->setCategory($category)
            ->setCity($city)
            ->setName((string) $dto->name)
            ->setSlug('' === $business->getSlug() ? $this->slugify((string) $dto->name).'-'.bin2hex(random_bytes(2)) : $business->getSlug())
            ->setDescription((string) $dto->description)
            ->setAddress((string) $dto->address)
            ->setLatitude($dto->latitude)
            ->setLongitude($dto->longitude)
            ->setLogoPath(UploadService::assertSafeImagePath($dto->logoPath))
            ->setCoverPath(UploadService::assertSafeImagePath($dto->coverPath))
            ->setPickupInstructions($dto->pickupInstructions)
            ->setPhone($dto->phone)
            ->setIsActive($dto->isActive)
            ->touch();
    }

    private function ownedBusiness(int $id): Business
    {
        $business = $this->entityManager->find(Business::class, $id);
        if (!$business instanceof Business || $business->getMerchant()->getId() !== $this->currentMerchant()->getId()) {
            throw new AccessDeniedHttpException('You do not have access to this business.');
        }

        return $business;
    }

    private function firstOwnedBusiness(): Business
    {
        $business = $this->entityManager->getRepository(Business::class)->findOneBy(['merchant' => $this->currentMerchant()]);
        if (!$business instanceof Business) {
            throw new NotFoundHttpException('Create a business before publishing baskets.');
        }

        return $business;
    }

    private function ownedBasket(int $id): Basket
    {
        $basket = $this->entityManager->find(Basket::class, $id);
        if (!$basket instanceof Basket || $basket->getBusiness()->getMerchant()->getId() !== $this->currentMerchant()->getId()) {
            throw new AccessDeniedHttpException('You do not have access to this basket.');
        }

        return $basket;
    }

    private function ownedReservation(int $id): Reservation
    {
        $reservation = $this->entityManager->find(Reservation::class, $id);
        if (!$reservation instanceof Reservation || !$reservation->isManagedBy($this->currentMerchant())) {
            throw new AccessDeniedHttpException('You do not have access to this reservation.');
        }

        return $reservation;
    }

    private function slugify(string $value): string
    {
        $value = preg_replace('/[^a-zA-Z0-9]+/', '-', strtolower($value)) ?? 'business';

        return trim($value, '-');
    }
}
