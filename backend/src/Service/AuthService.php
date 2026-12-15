<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\MerchantRegisterRequest;
use App\DTO\RegisterRequest;
use App\Entity\Merchant;
use App\Entity\User;
use App\Entity\UserProfile;
use App\Enum\MerchantStatus;
use App\Security\PasswordPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class AuthService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly MailerService $mailer,
        private readonly TokenService $tokenService,
        private readonly AuditLogger $audit,
        private readonly AdminProvisioner $adminProvisioner,
        #[Autowire('%env(VERIFICATION_TOKEN_TTL)%')] private readonly string $verificationTtl,
        #[Autowire('%env(RESET_TOKEN_TTL)%')] private readonly string $resetTtl,
    ) {
    }

    public function register(RegisterRequest $request): User
    {
        $email = strtolower(trim((string) $request->email));
        $existing = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if (null !== $existing) {
            // Deliberately silent: registration responses must not reveal whether
            // an account exists. No token is issued and no email is sent here.
            $this->audit->record('auth.register.duplicate', 'User', null, ['emailHash' => hash('sha256', $email)]);

            return $existing;
        }

        $user = new User();
        $user->setEmail($email)
            ->setFirstName((string) $request->firstName)
            ->setLastName((string) $request->lastName)
            ->setPhone($request->phone)
            ->setLocale($request->locale)
            ->setPassword($this->passwordHasher->hashPassword($user, (string) $request->password));

        $profile = new UserProfile();
        $profile->setUser($user);
        $user->setProfile($profile);

        $this->issueVerificationToken($user);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $this->mailer->sendVerification($user, (string) $this->verificationTokenPlain);
        $this->audit->record('auth.register', 'User', (string) $user->getId());

        return $user;
    }

    public function verifyEmail(string $token): User
    {
        $user = $this->entityManager->getRepository(User::class)
            ->findOneByValidVerificationToken(hash('sha256', $token));
        if (null === $user) {
            throw new \DomainException('This verification link is invalid or has expired.');
        }
        if ('ACTIVE' !== $user->getStatus()->value) {
            throw new \DomainException('This account is not available.');
        }

        $user->setEmailVerifiedAt(new \DateTimeImmutable())
            ->setVerificationTokenHash(null)
            ->setVerificationTokenExpiresAt(null)
            ->touch();
        $this->adminProvisioner->syncPrimaryRole($user);
        $this->entityManager->flush();
        $this->audit->record('auth.email.verified', 'User', (string) $user->getId());

        return $user;
    }

    public function resendVerification(string $email): void
    {
        $user = $this->entityManager->getRepository(User::class)->findOneByEmail($email);
        if (null === $user || $user->isEmailVerified() || 'ACTIVE' !== $user->getStatus()->value) {
            return;
        }

        $this->issueVerificationToken($user);
        $this->entityManager->flush();
        $this->mailer->sendVerification($user, (string) $this->verificationTokenPlain);
        $this->audit->record('auth.email.verification_resent', 'User', (string) $user->getId());
    }

    public function forgotPassword(string $email): void
    {
        $user = $this->entityManager->getRepository(User::class)->findOneByEmail($email);
        if (null === $user || 'ACTIVE' !== $user->getStatus()->value) {
            return;
        }

        $token = $this->generateToken();
        $user->setResetTokenHash(hash('sha256', $token))
            ->setResetTokenExpiresAt((new \DateTimeImmutable())->modify($this->resetTtl));
        $this->entityManager->flush();
        $this->mailer->sendPasswordReset($user, $token);
        $this->resetTokenPlain = $token;
        $this->audit->record('auth.password_reset.requested', 'User', (string) $user->getId());
    }

    public function resetPassword(string $token, string $newPassword): void
    {
        $user = $this->entityManager->getRepository(User::class)
            ->findOneByValidResetToken(hash('sha256', $token));
        if (null === $user || 'ACTIVE' !== $user->getStatus()->value) {
            throw new \DomainException('This reset link is invalid or has expired.');
        }
        if ($reason = PasswordPolicy::rejectionReason($newPassword, $user->getEmail())) {
            throw new BadRequestHttpException($reason);
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $newPassword))
            ->setResetTokenHash(null)
            ->setResetTokenExpiresAt(null)
            ->touch();
        $this->tokenService->revokeUserTokens($user);
        $this->entityManager->flush();
        $this->audit->record('auth.password_reset.completed', 'User', (string) $user->getId());
    }

    public function changePassword(User $user, string $current, string $new): void
    {
        if (!$this->passwordHasher->isPasswordValid($user, $current)) {
            throw new AccessDeniedException('Current password is incorrect.');
        }
        if ($this->passwordHasher->isPasswordValid($user, $new)) {
            throw new BadRequestHttpException('Le nouveau mot de passe doit être différent de l’actuel.');
        }
        if ($reason = PasswordPolicy::rejectionReason($new, $user->getEmail())) {
            throw new BadRequestHttpException($reason);
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $new))->touch();
        $this->tokenService->revokeUserTokens($user);
        $this->entityManager->flush();
        $this->audit->record('auth.password.changed', 'User', (string) $user->getId());
    }

    public function requestMerchant(User $user, MerchantRegisterRequest $request): Merchant
    {
        if (null !== $user->getMerchant()) {
            throw new \DomainException('A merchant request already exists for this account.');
        }

        $merchant = new Merchant();
        $merchant->setUser($user)
            ->setCompanyName((string) $request->companyName)
            ->setCity((string) $request->city)
            ->setPhone((string) $request->phone)
            ->setTaxId($request->taxId)
            ->setMessage($request->message)
            ->setStatus(MerchantStatus::Pending);
        $user->setMerchant($merchant);
        $this->entityManager->persist($merchant);
        $this->entityManager->flush();
        $this->mailer->sendMerchantRequestReceived($user, $merchant);
        $this->audit->record('merchant.application.submitted', 'Merchant', (string) $merchant->getId());

        return $merchant;
    }

    private ?string $verificationTokenPlain = null;
    private ?string $resetTokenPlain = null;

    public function takeVerificationToken(): ?string
    {
        $token = $this->verificationTokenPlain;
        $this->verificationTokenPlain = null;

        return $token;
    }

    public function takeResetToken(): ?string
    {
        $token = $this->resetTokenPlain;
        $this->resetTokenPlain = null;

        return $token;
    }

    private function issueVerificationToken(User $user): void
    {
        $token = $this->generateToken();
        $user->setVerificationTokenHash(hash('sha256', $token))
            ->setVerificationTokenExpiresAt((new \DateTimeImmutable())->modify($this->verificationTtl));
        $this->verificationTokenPlain = $token;
    }

    private function generateToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
