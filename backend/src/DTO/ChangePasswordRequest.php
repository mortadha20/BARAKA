<?php

declare(strict_types=1);

namespace App\DTO;

use App\Security\PasswordPolicy;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class ChangePasswordRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    public ?string $currentPassword = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 128)]
    #[Assert\Regex(pattern: '/^(?=.*[a-zA-Z])(?=.*\d).+$/', message: 'Le mot de passe doit contenir au moins une lettre et un chiffre.')]
    public ?string $newPassword = null;

    #[Assert\Callback]
    public function validatePasswordStrength(ExecutionContextInterface $context): void
    {
        PasswordPolicy::validate($this->newPassword, $context, 'newPassword');
    }
}
