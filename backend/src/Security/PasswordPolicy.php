<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Shared password-hygiene checks used by DTO validation and AuthService.
 */
final class PasswordPolicy
{
    private const COMMON_PASSWORDS = [
        'password1',
        'password12',
        'password123',
        '12345678',
        '123456789',
        '1234567a',
        '12345678a',
        'azerty12',
        'azerty123',
        'qwerty12',
        'qwerty123',
        'admin123',
        'admin1234',
        'baraka123',
        'demo1234',
        'demo1234!',
        'welcome1',
        'letmein1',
    ];

    public static function validate(?string $password, ExecutionContextInterface $context, string $path = 'password', ?string $email = null): void
    {
        if (null === $password || '' === $password) {
            return;
        }

        if ($reason = self::rejectionReason($password, $email)) {
            $context->buildViolation($reason)->atPath($path)->addViolation();
        }
    }

    public static function rejectionReason(string $password, ?string $email = null): ?string
    {
        $normalized = strtolower(trim($password));
        if (\in_array($normalized, self::COMMON_PASSWORDS, true)) {
            return 'Ce mot de passe est trop courant. Choisissez un mot de passe plus robuste.';
        }

        if (null !== $email && str_contains($email, '@')) {
            $localPart = strtolower(trim(explode('@', $email)[0]));
            if (\strlen($localPart) >= 3 && str_contains($normalized, $localPart)) {
                return 'Le mot de passe ne doit pas contenir votre adresse e-mail.';
            }
        }

        return null;
    }
}
