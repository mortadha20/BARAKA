<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\ContactRequest;
use App\DTO\NewsletterRequest;
use App\Entity\Basket;
use App\Entity\Business;
use App\Entity\ContactMessage;
use App\Entity\NewsletterSubscriber;
use App\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class PublicController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/baskets', methods: ['GET'])]
    public function baskets(Request $request): JsonResponse
    {
        $qb = $this->basketQuery($request);
        $pagination = $this->pagination($request);
        $sort = (string) $request->query->get('sort', 'newest');

        $countQb = $this->basketQuery($request, true);
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        if ('distance' === $sort) {
            $items = $qb->getQuery()->getResult();
            $lat = (float) $request->query->get('lat', 36.8065);
            $lng = (float) $request->query->get('lng', 10.1815);
            usort($items, static function (Basket $a, Basket $b) use ($lat, $lng): int {
                return self::distance($a, $lat, $lng) <=> self::distance($b, $lat, $lng);
            });
            $items = \array_slice($items, $pagination['offset'], $pagination['limit']);
        } else {
            $qb->setFirstResult($pagination['offset'])->setMaxResults($pagination['limit']);
            $items = $qb->getQuery()->getResult();
        }

        return $this->apiJson([
            'items' => $items,
            'total' => $total,
            'page' => $pagination['page'],
            'limit' => $pagination['limit'],
            'pages' => (int) ceil($total / $pagination['limit']),
        ], 200, ['basket:read']);
    }

    #[Route('/api/baskets/{id<\d+>}', methods: ['GET'])]
    public function basket(int $id): JsonResponse
    {
        $basket = $this->entityManager->getRepository(Basket::class)->findOneBy([
            'id' => $id,
            'isActive' => true,
        ]);
        if (!$basket instanceof Basket) {
            return $this->apiJson(['error' => 'not_found', 'message' => 'Basket not found.'], 404);
        }

        return $this->apiJson($basket, 200, ['basket:read']);
    }

    #[Route('/api/businesses', methods: ['GET'])]
    public function businesses(Request $request): JsonResponse
    {
        $qb = $this->entityManager->getRepository(Business::class)->createQueryBuilder('b')
            ->addSelect('c', 'city')
            ->join('b.category', 'c')
            ->join('b.city', 'city')
            ->andWhere('b.isActive = true');

        if ('' !== ($q = trim((string) $request->query->get('q', '')))) {
            $qb->andWhere('LOWER(b.name) LIKE :q')->setParameter('q', '%'.strtolower($q).'%');
        }
        if ('' !== ($category = (string) $request->query->get('category', ''))) {
            $qb->andWhere('c.slug = :category')->setParameter('category', $category);
        }
        if ('' !== ($city = (string) $request->query->get('city', ''))) {
            $qb->andWhere('city.slug = :city')->setParameter('city', $city);
        }
        $qb->orderBy('b.name', 'ASC');

        $pagination = $this->pagination($request);
        $total = (int) (clone $qb)->select('COUNT(b.id)')->getQuery()->getSingleScalarResult();
        $qb->setFirstResult($pagination['offset'])->setMaxResults($pagination['limit']);
        $items = $qb->getQuery()->getResult();

        return $this->apiJson([
            'items' => $items,
            'total' => $total,
            'page' => $pagination['page'],
            'pages' => (int) ceil($total / $pagination['limit']),
        ], 200, ['business:read']);
    }

    #[Route('/api/businesses/{id<\d+>}', methods: ['GET'])]
    public function business(int $id): JsonResponse
    {
        $business = $this->entityManager->getRepository(Business::class)->findOneBy(['id' => $id, 'isActive' => true]);
        if (!$business instanceof Business) {
            return $this->apiJson(['error' => 'not_found', 'message' => 'Business not found.'], 404);
        }

        return $this->apiJson($business, 200, ['business:read']);
    }

    #[Route('/api/businesses/{id<\d+>}/reviews', methods: ['GET'])]
    public function reviews(int $id): JsonResponse
    {
        $reviews = $this->entityManager->getRepository(Review::class)->findBy([
            'business' => $id,
            'status' => 'APPROVED',
        ], ['createdAt' => 'DESC'], 50);

        return $this->apiJson($reviews, 200, ['review:read']);
    }

    #[Route('/api/contact', methods: ['POST'])]
    public function contact(Request $request): JsonResponse
    {
        $dto = ContactRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $message = new ContactMessage();
        $message->setName((string) $dto->name)
            ->setEmail((string) $dto->email)
            ->setSubject($dto->subject)
            ->setBody((string) $dto->body)
            ->setLocale($dto->locale);
        $this->entityManager->persist($message);
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Votre message a été envoyé. Nous vous répondrons rapidement.'], 201);
    }

    #[Route('/api/newsletter', methods: ['POST'])]
    public function newsletter(Request $request): JsonResponse
    {
        $dto = NewsletterRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $email = strtolower(trim((string) $dto->email));
        $repository = $this->entityManager->getRepository(NewsletterSubscriber::class);
        if (null !== $repository->findOneBy(['email' => $email])) {
            throw new ConflictHttpException('This email is already subscribed.');
        }

        $subscriber = new NewsletterSubscriber();
        $subscriber->setEmail($email)->setLocale($dto->locale);
        $this->entityManager->persist($subscriber);
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Merci ! Vous êtes inscrit à la lettre BARAKA.'], 201);
    }

    private function basketQuery(Request $request, bool $countOnly = false): QueryBuilder
    {
        $qb = $this->entityManager->getRepository(Basket::class)->createQueryBuilder('b');
        if ($countOnly) {
            $qb->select('COUNT(DISTINCT b.id)');
        } else {
            $qb->addSelect('business', 'c', 'city', 's', 'i')->distinct();
        }
        $qb->join('b.business', 'business')
            ->join('business.category', 'c')
            ->join('business.city', 'city');
        if (!$countOnly) {
            $qb->leftJoin('b.slots', 's')->leftJoin('b.images', 'i');
        }
        $qb->andWhere('b.isActive = true')
            ->andWhere('business.isActive = true')
            ->andWhere('b.quantityAvailable > 0')
            ->andWhere('b.pickupEnd > :now')
            ->setParameter('now', new \DateTimeImmutable());

        if ('' !== ($q = trim((string) $request->query->get('q', '')))) {
            $qb->andWhere('(LOWER(b.title) LIKE :q OR LOWER(b.description) LIKE :q OR LOWER(business.name) LIKE :q)')
                ->setParameter('q', '%'.strtolower($q).'%');
        }
        if ('' !== ($category = (string) $request->query->get('category', ''))) {
            $qb->andWhere('c.slug = :category')->setParameter('category', $category);
        }
        if ('' !== ($city = (string) $request->query->get('city', ''))) {
            $qb->andWhere('city.slug = :city')->setParameter('city', $city);
        }
        if ('' !== ($min = (string) $request->query->get('minPrice', ''))) {
            $qb->andWhere('b.price >= :minPrice')->setParameter('minPrice', (int) $min);
        }
        if ('' !== ($max = (string) $request->query->get('maxPrice', ''))) {
            $qb->andWhere('b.price <= :maxPrice')->setParameter('maxPrice', (int) $max);
        }
        if ('' !== ($discount = (string) $request->query->get('minDiscount', ''))) {
            $minDiscount = (int) $discount;
            $qb->andWhere('(b.originalPrice - b.price) * 100 >= :minDiscount * b.originalPrice')
                ->setParameter('minDiscount', $minDiscount);
        }

        if ($countOnly) {
            return $qb;
        }

        $sort = (string) $request->query->get('sort', 'newest');
        if ('price_asc' === $sort) {
            return $qb->orderBy('b.price', 'ASC');
        }
        if ('price_desc' === $sort) {
            return $qb->orderBy('b.price', 'DESC');
        }
        if ('popular' === $sort) {
            return $qb->orderBy('business.ratingAvg', 'DESC')->addOrderBy('b.createdAt', 'DESC');
        }

        return $qb->orderBy('b.createdAt', 'DESC');
    }

    private static function distance(Basket $basket, float $lat, float $lng): float
    {
        $bLat = $basket->getBusiness()->getLatitude();
        $bLng = $basket->getBusiness()->getLongitude();
        if (null === $bLat || null === $bLng) {
            return \PHP_FLOAT_MAX;
        }

        $dLat = deg2rad($bLat - $lat);
        $dLng = deg2rad($bLng - $lng);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat)) * cos(deg2rad($bLat)) * sin($dLng / 2) ** 2;

        return 6371.0 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
