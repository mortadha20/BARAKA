<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AccessToken;
use App\Entity\OAuthExchangeCode;
use App\Entity\RefreshToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

final class TokenService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
        #[Autowire('%env(ACCESS_TOKEN_TTL)%')] private readonly string $accessTtl,
        #[Autowire('%env(REFRESH_TOKEN_TTL)%')] private readonly string $refreshTtl,
    ) {
    }

    /** @return array{accessToken: string, refreshToken: string, accessTokenExpiresAt: string, refreshTokenExpiresAt: string} */
    public function issueTokenPair(User $user): array
    {
        $access = $this->generateSecret();
        $refresh = $this->generateSecret();
        $now = new \DateTimeImmutable();

        $accessEntity = new AccessToken();
        $accessEntity->setUser($user)
            ->setTokenHash($this->hash($access))
            ->setExpiresAt($now->modify($this->accessTtl));
        $this->entityManager->persist($accessEntity);

        $refreshEntity = new RefreshToken();
        $refreshEntity->setUser($user)
            ->setTokenHash($this->hash($refresh))
            ->setFamilyId($this->generateSecret(16))
            ->setClientHash($this->clientHash())
            ->setExpiresAt($now->modify($this->refreshTtl));
        $this->entityManager->persist($refreshEntity);
        $this->entityManager->flush();
        $this->purgeExpiredForUser($user, $now);

        return [
            'accessToken' => $access,
            'refreshToken' => $refresh,
            'accessTokenExpiresAt' => $accessEntity->getExpiresAt()->format(\DATE_ATOM),
            'refreshTokenExpiresAt' => $refreshEntity->getExpiresAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array{accessToken: string, refreshToken: string, accessTokenExpiresAt: string, refreshTokenExpiresAt: string} */
    public function refresh(string $refreshToken): array
    {
        $hash = $this->hash($refreshToken);
        $entity = $this->entityManager->getRepository(RefreshToken::class)->findOneBy(['tokenHash' => $hash]);
        if (!$entity instanceof RefreshToken) {
            throw new \InvalidArgumentException('Invalid refresh token.');
        }

        if (null !== $entity->getRevokedAt()) {
            $this->revokeFamily($entity->getFamilyId());
            throw new \InvalidArgumentException('Refresh token reuse detected.');
        }

        if (!$entity->isValidAt(new \DateTimeImmutable())) {
            throw new \InvalidArgumentException('Expired refresh token.');
        }

        $clientHash = $this->clientHash();
        if (null !== $entity->getClientHash() && null !== $clientHash && !hash_equals($entity->getClientHash(), $clientHash)) {
            $this->revokeFamily($entity->getFamilyId());
            throw new \InvalidArgumentException('Refresh token reuse detected.');
        }

        $user = $entity->getUser();
        if ('ACTIVE' !== $user->getStatus()->value || !$user->isEmailVerified()) {
            $this->revokeFamily($entity->getFamilyId());
            throw new \InvalidArgumentException('Account is unavailable.');
        }

        $entity->revoke();

        $access = $this->generateSecret();
        $newRefresh = $this->generateSecret();
        $now = new \DateTimeImmutable();

        $accessEntity = new AccessToken();
        $accessEntity->setUser($entity->getUser())
            ->setTokenHash($this->hash($access))
            ->setExpiresAt($now->modify($this->accessTtl));
        $this->entityManager->persist($accessEntity);

        $newRefreshEntity = new RefreshToken();
        $newRefreshEntity->setUser($entity->getUser())
            ->setTokenHash($this->hash($newRefresh))
            ->setFamilyId($entity->getFamilyId())
            ->setClientHash($entity->getClientHash() ?? $this->clientHash())
            ->setExpiresAt($now->modify($this->refreshTtl));
        $this->entityManager->persist($newRefreshEntity);
        $this->entityManager->flush();

        return [
            'accessToken' => $access,
            'refreshToken' => $newRefresh,
            'accessTokenExpiresAt' => $accessEntity->getExpiresAt()->format(\DATE_ATOM),
            'refreshTokenExpiresAt' => $newRefreshEntity->getExpiresAt()->format(\DATE_ATOM),
        ];
    }

    public function revokeUserTokens(User $user): void
    {
        foreach ($this->entityManager->getRepository(AccessToken::class)->findBy(['user' => $user]) as $token) {
            $token->revoke();
        }
        foreach ($this->entityManager->getRepository(RefreshToken::class)->findBy(['user' => $user]) as $token) {
            $token->revoke();
        }
        $this->entityManager->flush();
    }

    public function purgeExpiredTokens(): int
    {
        $now = new \DateTimeImmutable();
        $revokedCutoff = $now->modify('-1 day');

        $deleted = 0;
        $deleted += (int) $this->entityManager->createQuery(
            'DELETE FROM App\Entity\AccessToken t WHERE t.expiresAt < :now OR (t.revokedAt IS NOT NULL AND t.revokedAt < :cutoff)'
        )->setParameter('now', $now)->setParameter('cutoff', $revokedCutoff)->execute();

        $deleted += (int) $this->entityManager->createQuery(
            'DELETE FROM App\Entity\RefreshToken t WHERE t.expiresAt < :now OR (t.revokedAt IS NOT NULL AND t.revokedAt < :cutoff)'
        )->setParameter('now', $now)->setParameter('cutoff', $revokedCutoff)->execute();

        $deleted += (int) $this->entityManager->createQuery(
            'DELETE FROM App\Entity\OAuthExchangeCode c WHERE c.expiresAt < :now OR (c.consumedAt IS NOT NULL AND c.consumedAt < :cutoff)'
        )->setParameter('now', $now)->setParameter('cutoff', $revokedCutoff)->execute();

        return $deleted;
    }

    private function purgeExpiredForUser(User $user, \DateTimeImmutable $now): void
    {
        $this->entityManager->createQuery(
            'DELETE FROM App\Entity\AccessToken t WHERE t.user = :user AND t.expiresAt < :now'
        )->setParameter('user', $user)->setParameter('now', $now)->execute();

        $this->entityManager->createQuery(
            'DELETE FROM App\Entity\RefreshToken t WHERE t.user = :user AND t.expiresAt < :now'
        )->setParameter('user', $user)->setParameter('now', $now)->execute();
    }

    private function revokeFamily(string $familyId): void
    {
        foreach ($this->entityManager->getRepository(RefreshToken::class)->findBy(['familyId' => $familyId]) as $token) {
            $token->revoke();
        }
        $this->entityManager->flush();
    }

    private function generateSecret(int $bytes = 32): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    private function hash(string $secret): string
    {
        return hash('sha256', $secret);
    }

    private function clientHash(): ?string
    {
        $userAgent = (string) ($this->requestStack->getCurrentRequest()?->headers->get('User-Agent') ?? '');
        if ('' === $userAgent) {
            return null;
        }

        return hash('sha256', $userAgent);
    }
}
