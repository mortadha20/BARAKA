<?php

declare(strict_types=1);

namespace App\DTO;

use App\Security\PasswordPolicy;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class ResetPasswordRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    public ?string $token = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 128)]
    #[Assert\Regex(pattern: '/^(?=.*[a-zA-Z])(?=.*\d).+$/', message: 'Le mot de passe doit contenir au moins une lettre et un chiffre.')]
    public ?string $password = null;

    #[Assert\Callback]
    public function validatePasswordStrength(ExecutionContextInterface $context): void
    {
        PasswordPolicy::validate($this->password, $context, 'password');
    }
}
