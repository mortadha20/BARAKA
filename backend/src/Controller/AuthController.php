<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\ChangePasswordRequest;
use App\DTO\LoginRequest;
use App\DTO\MerchantRegisterRequest;
use App\DTO\ProfileRequest;
use App\DTO\RegisterRequest;
use App\DTO\ResetPasswordRequest;
use App\Entity\User;
use App\Service\AdminProvisioner;
use App\Service\AuditLogger;
use App\Service\AuthService;
use App\Service\SecurityCookieService;
use App\Service\TokenService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class AuthController extends ApiController
{
    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly AuthService $authService,
        private readonly TokenService $tokenService,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly SecurityCookieService $cookies,
        private readonly AuditLogger $audit,
        private readonly AdminProvisioner $adminProvisioner,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
        #[Autowire('%env(MAILER_DSN)%')] private readonly string $mailerDsn,
    ) {
        parent::__construct($serializer, $validator);
    }

    #[Route('/api/auth/register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $dto = RegisterRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        try {
            $user = $this->authService->register($dto);
        } catch (\DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        return $this->apiJson(array_filter([
            'message' => 'Si cette adresse est éligible, un e-mail de vérification a été envoyé.',
            'verificationToken' => $this->demoToken($this->authService->takeVerificationToken()),
        ], static fn ($value): bool => null !== $value), 202);
    }

    #[Route('/api/auth/verify-email', methods: ['POST'])]
    public function verifyEmail(Request $request): JsonResponse
    {
        $token = (string) ($this->payload($request)['token'] ?? '');
        if ('' === $token) {
            throw new BadRequestHttpException('Verification token is required.');
        }

        try {
            $user = $this->authService->verifyEmail($token);
        } catch (\DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        return $this->apiJson(['message' => 'Adresse e-mail vérifiée.', 'user' => $this->normalizeUser($user)]);
    }

    #[Route('/api/auth/resend-verification', methods: ['POST'])]
    public function resendVerification(Request $request): JsonResponse
    {
        $email = (string) ($this->payload($request)['email'] ?? '');
        if ('' !== $email) {
            $this->authService->resendVerification($email);
        }

        return $this->apiJson(array_filter([
            'message' => 'Si nécessaire, un nouvel e-mail a été envoyé.',
            'verificationToken' => $this->demoToken($this->authService->takeVerificationToken()),
        ], static fn ($value): bool => null !== $value));
    }

    #[Route('/api/auth/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $dto = LoginRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $email = strtolower(trim((string) $dto->email));
        $user = $this->entityManager->getRepository(User::class)->findOneByEmail($email);
        if (!$user instanceof User) {
            $dummy = new User();
            $dummy->setPassword($this->passwordHasher->hashPassword($dummy, bin2hex(random_bytes(16))));
            $this->passwordHasher->isPasswordValid($dummy, (string) $dto->password);
        }
        $valid = $user instanceof User && $this->passwordHasher->isPasswordValid($user, (string) $dto->password);
        if (!$valid || !$user instanceof User || !$user->isEmailVerified() || 'ACTIVE' !== $user->getStatus()->value) {
            $this->audit->record('auth.login.failed', 'User', null, ['emailHash' => hash('sha256', $email)]);
            throw new UnauthorizedHttpException('Bearer', 'Invalid credentials or unavailable account.');
        }

        $this->adminProvisioner->syncPrimaryRole($user);
        $tokens = $this->tokenService->issueTokenPair($user);
        $this->audit->record('auth.login.success', 'User', (string) $user->getId());
        $response = $this->apiJson([
            'accessToken' => $tokens['accessToken'],
            'expiresAt' => $tokens['accessTokenExpiresAt'],
            'user' => $this->normalizeUser($user),
        ]);
        $this->cookies->attachSessionCookies($response, $request, $tokens['refreshToken'], $tokens['refreshTokenExpiresAt']);

        return $response;
    }

    #[Route('/api/auth/refresh', methods: ['POST'])]
    public function refresh(Request $request): JsonResponse
    {
        $token = (string) $request->cookies->get('refresh_token', '');
        if ('' === $token) {
            throw new UnauthorizedHttpException('Bearer', 'No refresh token provided.');
        }

        try {
            $tokens = $this->tokenService->refresh($token);
        } catch (\InvalidArgumentException $exception) {
            throw new UnauthorizedHttpException('Bearer', $exception->getMessage(), $exception);
        }

        $tokenEntity = $this->entityManager->getRepository(\App\Entity\RefreshToken::class)
            ->findOneBy(['tokenHash' => hash('sha256', $tokens['refreshToken'])]);
        $user = $tokenEntity?->getUser();

        $response = $this->apiJson([
            'accessToken' => $tokens['accessToken'],
            'expiresAt' => $tokens['accessTokenExpiresAt'],
            'user' => null !== $user ? $this->normalizeUser($user) : null,
        ]);
        $this->cookies->attachSessionCookies($response, $request, $tokens['refreshToken'], $tokens['refreshTokenExpiresAt']);

        return $response;
    }

    #[Route('/api/auth/logout', methods: ['POST'])]
    public function logout(Request $request): JsonResponse
    {
        $user = $this->getUser();
        if ($user instanceof User) {
            $this->tokenService->revokeUserTokens($user);
        }

        $response = $this->apiJson(['message' => 'Déconnecté.']);
        $this->cookies->attachClearedCookies($response, $request);
        $this->audit->record('auth.logout', 'User', $user instanceof User ? (string) $user->getId() : null);

        return $response;
    }

    #[Route('/api/auth/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        return $this->apiJson($this->normalizeUser($this->currentUser()));
    }

    #[Route('/api/auth/me', methods: ['PATCH'])]
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $dto = ProfileRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        $user->setFirstName((string) $dto->firstName)
            ->setLastName((string) $dto->lastName)
            ->setPhone($dto->phone)
            ->setLocale($dto->locale)
            ->touch();
        if (null === $user->getProfile()) {
            $profile = new \App\Entity\UserProfile();
            $profile->setUser($user);
            $user->setProfile($profile);
            $this->entityManager->persist($profile);
        }
        $user->getProfile()?->setBio($dto->bio)->setCity($dto->city);
        $this->entityManager->flush();

        return $this->apiJson(['message' => 'Profil mis à jour.', 'user' => $this->normalizeUser($user)]);
    }

    #[Route('/api/auth/change-password', methods: ['POST'])]
    public function changePassword(Request $request): JsonResponse
    {
        $dto = ChangePasswordRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        try {
            $this->authService->changePassword($this->currentUser(), (string) $dto->currentPassword, (string) $dto->newPassword);
        } catch (\Symfony\Component\Security\Core\Exception\AccessDeniedException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        return $this->apiJson(['message' => 'Mot de passe modifié.']);
    }

    #[Route('/api/auth/forgot-password', methods: ['POST'])]
    public function forgotPassword(Request $request): JsonResponse
    {
        $email = (string) ($this->payload($request)['email'] ?? '');
        if ('' !== $email) {
            $this->authService->forgotPassword($email);
        }

        return $this->apiJson(array_filter([
            'message' => 'Si ce compte existe, un e-mail de réinitialisation a été envoyé.',
            'resetToken' => $this->demoToken($this->authService->takeResetToken()),
        ], static fn ($value): bool => null !== $value));
    }

    #[Route('/api/auth/reset-password', methods: ['POST'])]
    public function resetPassword(Request $request): JsonResponse
    {
        $dto = ResetPasswordRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        try {
            $this->authService->resetPassword((string) $dto->token, (string) $dto->password);
        } catch (\DomainException $exception) {
            throw new BadRequestHttpException('This reset link is invalid or has expired.');
        }

        return $this->apiJson(['message' => 'Mot de passe réinitialisé. Vous pouvez vous connecter.']);
    }

    #[Route('/api/merchant/register', methods: ['POST'])]
    public function registerMerchant(Request $request): JsonResponse
    {
        $dto = MerchantRegisterRequest::fromArray($this->payload($request));
        if ($response = $this->validate($dto)) {
            return $response;
        }

        try {
            $merchant = $this->authService->requestMerchant($this->currentUser(), $dto);
        } catch (\DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage(), $exception);
        }

        return $this->apiJson([
            'message' => 'Demande envoyée. Elle sera examinée par notre équipe.',
            'status' => $merchant->getStatus()->value,
        ], 201);
    }

    private function demoToken(?string $token): ?string
    {
        if (null === $token || 'dev' !== $this->environment || !str_starts_with($this->mailerDsn, 'null://')) {
            return null;
        }

        return $token;
    }

    private function normalizeUser(User $user): mixed
    {
        return $this->apiSerializer->normalize($user, 'json', ['groups' => ['user:read']]);
    }
}
