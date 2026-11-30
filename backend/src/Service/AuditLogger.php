<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class AuditLogger
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RequestStack $requestStack,
    ) {
    }

    /** @param array<string, mixed> $context */
    public function record(string $action, ?string $subjectType = null, ?string $subjectId = null, array $context = []): void
    {
        $log = new AuditLog();
        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();
        $log->setActor($user instanceof User ? $user : null)
            ->setAction($action)
            ->setSubjectType($subjectType)
            ->setSubjectId($subjectId)
            ->setContext($this->sanitize($context))
            ->setIp($this->requestStack->getCurrentRequest()?->getClientIp());
        $this->entityManager->persist($log);
        $this->entityManager->flush();
    }

    /** @param array<string, mixed> $context
     *  @return array<string, mixed>
     */
    private function sanitize(array $context): array
    {
        $safe = [];
        foreach ($context as $key => $value) {
            if (\is_scalar($value)) {
                $safe[(string) $key] = $value;
            }
        }

        return $safe;
    }
}
