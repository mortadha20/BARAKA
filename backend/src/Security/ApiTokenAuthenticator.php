<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\AccessToken;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge as PassportUserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class ApiTokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('Authorization')
            && str_starts_with((string) $request->headers->get('Authorization'), 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $raw = substr((string) $request->headers->get('Authorization'), 7);
        if ('' === $raw || \strlen($raw) > 512) {
            throw new CustomUserMessageAuthenticationException('Invalid access token.');
        }

        $tokenHash = hash('sha256', $raw);
        $token = $this->entityManager->getRepository(AccessToken::class)->findOneBy(['tokenHash' => $tokenHash]);
        if (!$token instanceof AccessToken || !$token->isValidAt(new \DateTimeImmutable())) {
            throw new CustomUserMessageAuthenticationException('Invalid or expired access token.');
        }

        $user = $token->getUser();
        if ($user->getStatus()->value !== 'ACTIVE') {
            throw new CustomUserMessageAuthenticationException('Account is suspended.');
        }

        return new SelfValidatingPassport(new PassportUserBadge(
            $user->getUserIdentifier(),
            static fn (): User => $user,
        ));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse(
            ['error' => 'unauthorized', 'message' => 'Authentication required or token expired.'],
            Response::HTTP_UNAUTHORIZED,
        );
    }
}
