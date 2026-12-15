<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AuditLog;
use App\Entity\Basket;
use App\Entity\Business;
use App\Entity\City;
use App\Entity\ContactMessage;
use App\Entity\FoodCategory;
use App\Entity\Governorate;
use App\Entity\ImpactRecord;
use App\Entity\Merchant;
use App\Entity\Payment;
use App\Entity\Reservation;
use App\Entity\Review;
use App\Entity\User;
use App\Enum\AccountStatus;
use App\Enum\ContactStatus;
use App\Enum\MerchantStatus;
use App\Enum\ReviewStatus;
use App\Service\AdminProvisioner;
use App\Service\AuditLogger;
use App\Service\TokenService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AdminController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly AuditLogger $audit,
        private readonly AdminProvisioner $adminProvisioner,
        private readonly TokenService $tokenService,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/admin/overview', methods: ['GET'])]
    public function overview(): JsonResponse
    {
        $count = fn (string $entity): int => (int) $this->entityManager->getRepository($entity)->count([]);
        $revenue = $this->entityManager->createQuery(
            'SELECT COALESCE(SUM(p.amount), 0) FROM App\Entity\Payment p WHERE p.status = :status'
        )->setParameter('status', 'PAID')->getSingleScalarResult();

        return $this->apiJson([
            'users' => $count(User::class),
            'merchantsPending' => (int) $this->entityManager->getRepository(Merchant::class)->count(['status' => MerchantStatus::Pending]),
            'businesses' => $count(Business::class),
            'baskets' => $count(Basket::class),
            'reservations' => $count(Reservation::class),
            'revenue' => (int) $revenue,
            'contactMessages' => (int) $this->entityManager->getRepository(ContactMessage::class)->count(['status' => ContactStatus::Open]),
        ]);
    }

    #[Route('/api/admin/users', methods: ['GET'])]
    public function users(Request $request): JsonResponse
    {
        $qb = $this->entityManager->getRepository(User::class)->createQueryBuilder('u');
        $q = str_replace(['%', '_'], '', trim((string) $request->query->get('q', '')));
        if ('' !== $q) {
            $qb->andWhere('LOWER(u.email) LIKE :search OR LOWER(u.firstName) LIKE :search OR LOWER(u.lastName) LIKE :search')
                ->setParameter('search', '%'.strtolower($q).'%');
        }
        $status = (string) $request->query->get('status', '');
        if (\in_array($status, ['ACTIVE', 'SUSPENDED'], true)) {
            $qb->andWhere('u.status = :status')->setParameter('status', AccountStatus::from($status));
        }
        $role = (string) $request->query->get('role', '');
        if (\in_array($role, ['ROLE_USER', 'ROLE_MERCHANT', 'ROLE_ADMIN'], true)) {
            $qb->andWhere('CAST(u.roles AS TEXT) LIKE :role')->setParameter('role', '%'.$role.'%');
        }
        $qb->orderBy('u.createdAt', 'DESC');

        return $this->paginate($qb, $request, ['admin:read']);
    }

    #[Route('/api/admin/users/{id<\d+>}', methods: ['PATCH'])]
    public function updateUser(int $id, Request $request): JsonResponse
    {
        $user = $this->findOr404(User::class, $id);
        $this->adminProvisioner->assertMutable($user);
        $data = $this->payload($request);

        if (\array_key_exists('status', $data)) {
            if (!\in_array($data['status'], ['ACTIVE', 'SUSPENDED'], true)) {
                throw new BadRequestHttpException('Invalid account status.');
            }
            $user->setStatus(AccountStatus::from($data['status']));
        }
        if (\array_key_exists('roles', $data)) {
            if (!\is_array($data['roles'])) {
                throw new BadRequestHttpException('Roles must be an array.');
            }
            $allowed = ['ROLE_USER', 'ROLE_MERCHANT'];
            $roles = array_values(array_filter($data['roles'], static fn ($role): bool => \is_string($role) && \in_array($role, $allowed, true)));
            if (\count($roles) !== \count($data['roles'])) {
                throw new BadRequestHttpException('Privileged roles cannot be assigned through this endpoint.');
            }
            $user->setRoles($roles);
        }
        $user->touch();
        $this->entityManager->flush();
        if (AccountStatus::Suspended === $user->getStatus() || \array_key_exists('roles', $data)) {
            $this->tokenService->revokeUserTokens($user);
        }
        $this->audit->record('admin.user.updated', 'User', (string) $id, ['fields' => implode(',', array_keys($data))]);

        return $this->apiJson(['message' => 'Utilisateur mis à jour.']);
    }

    #[Route('/api/admin/merchants', methods: ['GET'])]
    public function merchants(): JsonResponse
    {
        $merchants = $this->entityManager->getRepository(Merchant::class)->findBy([], ['submittedAt' => 'DESC']);

        return $this->apiJson($merchants, 200, ['admin:read']);
    }

    #[Route('/api/admin/merchants/{id<\d+>}/review', methods: ['POST'])]
    public function reviewMerchant(int $id, Request $request): JsonResponse
    {
        $merchant = $this->findOr404(Merchant::class, $id);
        $data = $this->payload($request);
        $decision = (string) ($data['decision'] ?? '');
        if (!\in_array($decision, ['APPROVED', 'REJECTED', 'SUSPENDED'], true)) {
            throw new BadRequestHttpException('Invalid decision.');
        }

        $note = isset($data['note']) && \is_string($data['note']) ? trim($data['note']) : null;
        if (null !== $note && mb_strlen($note) > 500) {
            throw new BadRequestHttpException('Review note must not exceed 500 characters.');
        }

        $merchant->review(MerchantStatus::from($decision), $note);
        $user = $merchant->getUser();
        $roles = $user->getRoles();
        $isAdmin = \in_array('ROLE_ADMIN', $roles, true) || \in_array('ROLE_SUPER_ADMIN', $roles, true);
        if (MerchantStatus::Approved === $merchant->getStatus()) {
            $roles[] = 'ROLE_MERCHANT';
            foreach ($this->entityManager->getRepository(Business::class)->findBy(['merchant' => $merchant]) as $business) {
                $business->setVerifiedAt(new \DateTimeImmutable());
            }
        } elseif (!$isAdmin) {
            $roles = array_values(array_filter($roles, static fn (string $role): bool => 'ROLE_MERCHANT' !== $role));
        }
        $user->setRoles($roles);
        $this->entityManager->flush();
        if (MerchantStatus::Approved !== $merchant->getStatus()) {
            $this->tokenService->revokeUserTokens($user);
        }
        $this->audit->record('admin.merchant.reviewed', 'Merchant', (string) $id, ['decision' => $decision]);

        return $this->apiJson(['message' => 'Décision enregistrée.', 'status' => $decision]);
    }

    #[Route('/api/admin/businesses', methods: ['GET'])]
    public function businesses(): JsonResponse
    {
        return $this->apiJson($this->entityManager->getRepository(Business::class)->findBy([], ['createdAt' => 'DESC']), 200, ['admin:read']);
    }

    #[Route('/api/admin/businesses/{id<\d+>}', methods: ['PATCH'])]
    public function updateBusiness(int $id, Request $request): JsonResponse
    {
        $business = $this->findOr404(Business::class, $id);
        $data = $this->payload($request);
        if (\array_key_exists('isActive', $data)) {
            $business->setIsActive((bool) $data['isActive']);
        }
        if (!empty($data['verify'])) {
            $business->setVerifiedAt(new \DateTimeImmutable());
        }
        $business->touch();
        $this->entityManager->flush();
        $this->audit->record('admin.business.updated', 'Business', (string) $id, ['fields' => implode(',', array_keys($data))]);

        return $this->apiJson(['message' => 'Établissement mis à jour.']);
    }

    #[Route('/api/admin/baskets', methods: ['GET'])]
    public function baskets(): JsonResponse
    {
        return $this->apiJson($this->entityManager->getRepository(Basket::class)->findBy([], ['createdAt' => 'DESC']), 200, ['admin:read']);
    }

    #[Route('/api/admin/baskets/{id<\d+>}', methods: ['PATCH'])]
    public function updateBasket(int $id, Request $request): JsonResponse
    {
        $basket = $this->findOr404(Basket::class, $id);
        $data = $this->payload($request);
        if (\array_key_exists('isActive', $data)) {
            $basket->setIsActive((bool) $data['isActive']);
        }
        $basket->touch();
        $this->entityManager->flush();
        $this->audit->record('admin.basket.updated', 'Basket', (string) $id);

        return $this->apiJson(['message' => 'Panier mis à jour.']);
    }

    #[Route('/api/admin/reservations', methods: ['GET'])]
    public function reservations(): JsonResponse
    {
        return $this->apiJson(
            $this->entityManager->getRepository(Reservation::class)->findBy([], ['createdAt' => 'DESC'], 200),
            200,
            ['reservation:read', 'reservation:basket', 'payment:read', 'admin:read'],
        );
    }

    #[Route('/api/admin/payments', methods: ['GET'])]
    public function payments(): JsonResponse
    {
        return $this->apiJson($this->entityManager->getRepository(Payment::class)->findBy([], ['createdAt' => 'DESC'], 200), 200, ['payment:read']);
    }

    #[Route('/api/admin/reviews', methods: ['GET'])]
    public function reviews(): JsonResponse
    {
        return $this->apiJson($this->entityManager->getRepository(Review::class)->findBy([], ['createdAt' => 'DESC'], 200), 200, ['review:read']);
    }

    #[Route('/api/admin/reviews/{id<\d+>}', methods: ['PATCH'])]
    public function updateReview(int $id, Request $request): JsonResponse
    {
        $review = $this->findOr404(Review::class, $id);
        $status = (string) ($this->payload($request)['status'] ?? '');
        if (!\in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true)) {
            throw new BadRequestHttpException('Invalid review status.');
        }
        $review->setStatus(ReviewStatus::from($status));
        $this->entityManager->flush();
        $this->refreshBusinessRating($review->getBusiness());
        $this->audit->record('admin.review.updated', 'Review', (string) $id, ['status' => $status]);

        return $this->apiJson(['message' => 'Avis mis à jour.']);
    }

    #[Route('/api/admin/categories', methods: ['GET'])]
    public function categories(): JsonResponse
    {
        return $this->apiJson($this->entityManager->getRepository(FoodCategory::class)->findBy([], ['position' => 'ASC']), 200, ['admin:read']);
    }

    #[Route('/api/admin/categories', methods: ['POST'])]
    public function createCategory(Request $request): JsonResponse
    {
        $data = $this->payload($request);
        $category = new FoodCategory();
        $this->applyCategory($category, $data);
        $this->entityManager->persist($category);
        $this->entityManager->flush();

        return $this->apiJson($category, 201, ['admin:read']);
    }

    #[Route('/api/admin/categories/{id<\d+>}', methods: ['PATCH', 'DELETE'])]
    public function manageCategory(int $id, Request $request): JsonResponse
    {
        $category = $this->findOr404(FoodCategory::class, $id);
        if ('DELETE' === $request->getMethod()) {
            if ($this->entityManager->getRepository(Business::class)->count(['category' => $category]) > 0) {
                throw new BadRequestHttpException('This category is still in use.');
            }
            $this->entityManager->remove($category);
        } else {
            $this->applyCategory($category, $this->payload($request));
        }
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Catégorie mise à jour.']);
    }

    #[Route('/api/admin/governorates', methods: ['GET', 'POST'])]
    public function governorates(Request $request): JsonResponse
    {
        if ('POST' === $request->getMethod()) {
            $data = $this->payload($request);
            $name = $this->requireText($data, 'name', 120);
            $code = $this->requireText($data, 'code', 16);
            $governorate = new Governorate();
            $governorate->setName($name)
                ->setNameEn($this->text($data, 'nameEn', $name))
                ->setNameAr($this->text($data, 'nameAr', $name))
                ->setCode($code);
            $this->entityManager->persist($governorate);
            $this->entityManager->flush();
            $this->audit->record('admin.governorate.created', 'Governorate', (string) $governorate->getId());

            return $this->apiJson($governorate, 201, ['admin:read']);
        }

        return $this->apiJson($this->entityManager->getRepository(Governorate::class)->findBy([], ['name' => 'ASC']), 200, ['admin:read']);
    }

    #[Route('/api/admin/cities', methods: ['GET', 'POST'])]
    public function cities(Request $request): JsonResponse
    {
        if ('POST' === $request->getMethod()) {
            $data = $this->payload($request);
            $name = $this->requireText($data, 'name', 120);
            $governorate = $this->findOr404(Governorate::class, (int) ($data['governorateId'] ?? 0));
            $city = new City();
            $city->setGovernorate($governorate)
                ->setName($name)
                ->setNameEn($this->text($data, 'nameEn', $name))
                ->setNameAr($this->text($data, 'nameAr', $name))
                ->setSlug($this->slugify($name));
            $this->entityManager->persist($city);
            $this->entityManager->flush();
            $this->audit->record('admin.city.created', 'City', (string) $city->getId());

            return $this->apiJson($city, 201, ['admin:read']);
        }

        return $this->apiJson($this->entityManager->getRepository(City::class)->findBy([], ['name' => 'ASC']), 200, ['admin:read']);
    }

    #[Route('/api/admin/impact', methods: ['GET', 'POST'])]
    public function impact(Request $request): JsonResponse
    {
        if ('POST' === $request->getMethod()) {
            $data = $this->payload($request);
            try {
                $date = new \DateTimeImmutable((string) ($data['recordedAt'] ?? 'today'));
            } catch (\Exception) {
                throw new BadRequestHttpException('Invalid recordedAt date.');
            }
            $label = isset($data['label']) && \is_string($data['label']) ? mb_substr(trim($data['label']), 0, 255) : null;
            $record = $this->entityManager->getRepository(ImpactRecord::class)->findOneBy(['recordedAt' => $date]) ?? new ImpactRecord();
            $record->setRecordedAt($date)
                ->setMealsSaved(max(0, (int) ($data['mealsSaved'] ?? 0)))
                ->setActiveBusinesses(max(0, (int) ($data['activeBusinesses'] ?? 0)))
                ->setActiveCustomers(max(0, (int) ($data['activeCustomers'] ?? 0)))
                ->setCo2SavedKg(max(0, (int) ($data['co2SavedKg'] ?? 0)))
                ->setLabel($label);
            $this->entityManager->persist($record);
            $this->entityManager->flush();
            $this->audit->record('admin.impact.updated', 'ImpactRecord', $date->format('Y-m-d'));

            return $this->apiJson(['message' => 'Statistiques enregistrées.'], 201);
        }

        return $this->apiJson($this->entityManager->getRepository(ImpactRecord::class)->findBy([], ['recordedAt' => 'DESC'], 30), 200, ['admin:read']);
    }

    #[Route('/api/admin/messages', methods: ['GET'])]
    public function messages(): JsonResponse
    {
        return $this->apiJson($this->entityManager->getRepository(ContactMessage::class)->findBy([], ['createdAt' => 'DESC'], 200), 200, ['admin:read']);
    }

    #[Route('/api/admin/messages/{id<\d+>}', methods: ['PATCH'])]
    public function updateMessage(int $id, Request $request): JsonResponse
    {
        $message = $this->findOr404(ContactMessage::class, $id);
        $status = (string) ($this->payload($request)['status'] ?? '');
        if (!\in_array($status, ['OPEN', 'IN_PROGRESS', 'CLOSED'], true)) {
            throw new BadRequestHttpException('Invalid status.');
        }
        $message->setStatus(ContactStatus::from($status));
        $this->entityManager->flush();
        $this->audit->record('admin.message.updated', 'ContactMessage', (string) $id, ['status' => $status]);

        return $this->apiJson(['message' => 'Statut mis à jour.']);
    }

    #[Route('/api/admin/audit-logs', methods: ['GET'])]
    public function auditLogs(Request $request): JsonResponse
    {
        return $this->paginate($this->auditQuery($request), $request, ['admin:read'], 100);
    }

    #[Route('/api/admin/auth-events', methods: ['GET'])]
    public function authEvents(Request $request): JsonResponse
    {
        $request->query->set('prefix', 'auth.');

        return $this->paginate($this->auditQuery($request), $request, ['admin:read'], 100);
    }

    private function auditQuery(Request $request): QueryBuilder
    {
        $qb = $this->entityManager->getRepository(AuditLog::class)->createQueryBuilder('a');
        $prefix = str_replace(['%', '_'], '', trim((string) $request->query->get('prefix', '')));
        if ('' !== $prefix) {
            $qb->andWhere('a.action LIKE :prefix')->setParameter('prefix', $prefix.'%');
        }
        $action = trim((string) $request->query->get('action', ''));
        if ('' !== $action) {
            $qb->andWhere('a.action = :action')->setParameter('action', $action);
        }
        $qb->orderBy('a.createdAt', 'DESC');

        return $qb;
    }

    private function paginate(QueryBuilder $qb, Request $request, array $groups, int $maxLimit = 100): JsonResponse
    {
        $pagination = $this->pagination($request, $maxLimit);
        $aliases = $qb->getRootAliases();
        $alias = $aliases[0] ?? 'e';
        $countQuery = (clone $qb)->resetDQLPart('orderBy')->select(sprintf('COUNT(%s.id)', $alias))->getQuery();
        $total = (int) $countQuery->getSingleScalarResult();
        $items = $qb->setFirstResult($pagination['offset'])->setMaxResults($pagination['limit'])->getQuery()->getResult();

        return $this->apiJson([
            'items' => $items,
            'total' => $total,
            'page' => $pagination['page'],
            'limit' => $pagination['limit'],
            'pages' => (int) max(1, ceil($total / $pagination['limit'])),
        ], 200, $groups);
    }

    private function findOr404(string $entityClass, int $id): object
    {
        $entity = $this->entityManager->find($entityClass, $id);
        if (null === $entity) {
            throw new NotFoundHttpException('Resource not found.');
        }

        return $entity;
    }

    /** @param array<string, mixed> $data */
    private function text(array $data, string $key, string $default = ''): string
    {
        return isset($data[$key]) && \is_string($data[$key]) ? trim($data[$key]) : $default;
    }

    /** @param array<string, mixed> $data */
    private function requireText(array $data, string $key, int $maxLength = 120): string
    {
        $value = $this->text($data, $key);
        if ('' === $value || mb_strlen($value) > $maxLength) {
            throw new BadRequestHttpException(sprintf('Field "%s" is required (1-%d characters).', $key, $maxLength));
        }

        return $value;
    }

    /** @param array<string, mixed> $data */
    private function applyCategory(FoodCategory $category, array $data): void
    {
        $name = $this->requireText($data, 'name', 120);
        $category->setName($name)
            ->setNameEn($this->text($data, 'nameEn', $name))
            ->setNameAr($this->text($data, 'nameAr', $name))
            ->setIcon($this->text($data, 'icon', 'utensils'))
            ->setPosition((int) ($data['position'] ?? 0));
        if ('' === $category->getSlug()) {
            $category->setSlug($this->slugify($name));
        }
    }

    private function slugify(string $value): string
    {
        $value = preg_replace('/[^a-zA-Z0-9]+/', '-', strtolower($value)) ?: 'item';

        return trim($value, '-');
    }

    private function refreshBusinessRating(Business $business): void
    {
        $result = $this->entityManager->createQuery(
            'SELECT AVG(r.rating) AS average, COUNT(r.id) AS total FROM App\Entity\Review r
             WHERE r.business = :business AND r.status = :status'
        )->setParameter('business', $business)->setParameter('status', ReviewStatus::Approved)->getSingleArrayResult();
        $business->recalculateRating((float) ($result['average'] ?? 0), (int) ($result['total'] ?? 0));
        $this->entityManager->flush();
    }
}
