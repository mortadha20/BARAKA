<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\AddressRequest;
use App\DTO\ReservationRequest;
use App\DTO\ReviewRequest;
use App\Entity\Address;
use App\Entity\Business;
use App\Entity\Favorite;
use App\Entity\Notification;
use App\Entity\Reservation;
use App\Entity\Review;
use App\Enum\ReservationStatus;
use App\Enum\ReviewStatus;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CustomerController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly ReservationService $reservationService,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/reservations', methods: ['POST'])]
    public function createReservation(Request $request): JsonResponse
    {
        $dto = ReservationRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $reservation = $this->reservationService->create($this->currentUser(), $dto);

        return $this->apiJson($reservation, 201, ['reservation:read', 'reservation:basket', 'payment:read']);
    }

    #[Route('/api/me/reservations', methods: ['GET'])]
    public function myReservations(Request $request): JsonResponse
    {
        $status = (string) $request->query->get('status', '');
        $criteria = ['user' => $this->currentUser()];
        if ('' !== $status) {
            $parsed = ReservationStatus::tryFrom($status);
            if (null === $parsed) {
                throw new BadRequestHttpException('Invalid reservation status.');
            }
            $criteria['status'] = $parsed;
        }
        $reservations = $this->entityManager->getRepository(Reservation::class)
            ->findBy($criteria, ['createdAt' => 'DESC'], 100);

        return $this->apiJson($reservations, 200, ['reservation:read', 'reservation:basket', 'payment:read']);
    }

    #[Route('/api/reservations/{reference}', methods: ['GET'])]
    public function reservation(string $reference): JsonResponse
    {
        $reservation = $this->findReservationForCurrentUser($reference);

        return $this->apiJson($reservation, 200, ['reservation:read', 'reservation:basket', 'payment:read']);
    }

    #[Route('/api/reservations/{reference}/cancel', methods: ['POST'])]
    public function cancelReservation(string $reference): JsonResponse
    {
        $reservation = $this->findReservationForCurrentUser($reference);
        $this->reservationService->cancel($reservation, $this->currentUser());

        return $this->apiJson(['message' => 'Réservation annulée.']);
    }

    #[Route('/api/me/favorites', methods: ['GET'])]
    public function favorites(): JsonResponse
    {
        $favorites = $this->entityManager->getRepository(Favorite::class)
            ->findBy(['user' => $this->currentUser()], ['createdAt' => 'DESC']);
        $businesses = array_map(static fn (Favorite $favorite): Business => $favorite->getBusiness(), $favorites);

        return $this->apiJson($businesses, 200, ['business:read']);
    }

    #[Route('/api/me/favorites/{id<\d+>}', methods: ['POST'])]
    public function addFavorite(int $id): JsonResponse
    {
        $user = $this->currentUser();
        $business = $this->entityManager->find(Business::class, $id);
        if (!$business instanceof Business) {
            throw new NotFoundHttpException('Business not found.');
        }

        $repository = $this->entityManager->getRepository(Favorite::class);
        if (null === $repository->findOneBy(['user' => $user, 'business' => $business])) {
            $favorite = new Favorite();
            $favorite->setUser($user)->setBusiness($business);
            $this->entityManager->persist($favorite);
            $this->entityManager->flush();
        }

        return $this->apiJson(['message' => 'Ajouté aux favoris.'], 201);
    }

    #[Route('/api/me/favorites/{id<\d+>}', methods: ['DELETE'])]
    public function removeFavorite(int $id): JsonResponse
    {
        $favorite = $this->entityManager->getRepository(Favorite::class)->findOneBy([
            'user' => $this->currentUser(),
            'business' => $id,
        ]);
        if ($favorite instanceof Favorite) {
            $this->entityManager->remove($favorite);
            $this->entityManager->flush();
        }

        return $this->apiJson(['message' => 'Retiré des favoris.']);
    }

    #[Route('/api/me/notifications', methods: ['GET'])]
    public function notifications(): JsonResponse
    {
        $notifications = $this->entityManager->getRepository(Notification::class)
            ->findBy(['user' => $this->currentUser()], ['createdAt' => 'DESC'], 100);

        return $this->apiJson($notifications, 200, ['notification:read']);
    }

    #[Route('/api/me/notifications/{id<\d+>}/read', methods: ['PATCH'])]
    public function markNotificationRead(int $id): JsonResponse
    {
        $notification = $this->entityManager->find(Notification::class, $id);
        if (!$notification instanceof Notification || $notification->getUser()->getId() !== $this->currentUser()->getId()) {
            throw new NotFoundHttpException('Notification not found.');
        }
        $notification->setIsRead(true);
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Notification marquée comme lue.']);
    }

    #[Route('/api/me/addresses', methods: ['GET'])]
    public function addresses(): JsonResponse
    {
        $addresses = $this->entityManager->getRepository(Address::class)
            ->findBy(['user' => $this->currentUser()], ['id' => 'DESC']);

        return $this->apiJson($addresses, 200, ['address:read']);
    }

    #[Route('/api/me/addresses', methods: ['POST'])]
    public function createAddress(Request $request): JsonResponse
    {
        $dto = AddressRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $address = new Address();
        $this->applyAddress($address, $dto);
        $this->entityManager->persist($address);
        $this->entityManager->flush();

        return $this->apiJson($address, 201, ['address:read']);
    }

    #[Route('/api/me/addresses/{id<\d+>}', methods: ['DELETE'])]
    public function deleteAddress(int $id): JsonResponse
    {
        $address = $this->entityManager->find(Address::class, $id);
        if (!$address instanceof Address || $address->getUser()->getId() !== $this->currentUser()->getId()) {
            throw new NotFoundHttpException('Address not found.');
        }
        $this->entityManager->remove($address);
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Adresse supprimée.']);
    }

    #[Route('/api/businesses/{id<\d+>}/reviews', methods: ['POST'])]
    public function createReview(int $id, Request $request): JsonResponse
    {
        $business = $this->entityManager->find(Business::class, $id);
        if (!$business instanceof Business) {
            throw new NotFoundHttpException('Business not found.');
        }
        if (null !== $this->entityManager->getRepository(Review::class)->findOneBy([
            'user' => $this->currentUser(), 'business' => $business,
        ])) {
            throw new ConflictHttpException('You have already reviewed this business.');
        }

        $dto = ReviewRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $review = new Review();
        $review->setUser($this->currentUser())
            ->setBusiness($business)
            ->setRating((int) $dto->rating)
            ->setComment((string) $dto->comment)
            ->setStatus(ReviewStatus::Pending);
        $this->entityManager->persist($review);
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Merci ! Votre avis est en attente de modération.'], 201);
    }

    private function findReservationForCurrentUser(string $reference): Reservation
    {
        $reservation = $this->entityManager->getRepository(Reservation::class)->findOneBy(['reference' => $reference]);
        if (!$reservation instanceof Reservation || !$reservation->belongsTo($this->currentUser())) {
            throw new NotFoundHttpException('Reservation not found.');
        }

        return $reservation;
    }

    private function applyAddress(Address $address, AddressRequest $dto): void
    {
        $city = $this->entityManager->find(\App\Entity\City::class, (int) $dto->cityId);
        if (!$city instanceof \App\Entity\City) {
            throw new ConflictHttpException('City not found.');
        }
        $address->setUser($this->currentUser())
            ->setLabel((string) $dto->label)
            ->setStreet((string) $dto->street)
            ->setCity($city)
            ->setLatitude($dto->latitude)
            ->setLongitude($dto->longitude)
            ->setIsDefault($dto->isDefault);
    }
}
