<?php

declare(strict_types=1);

namespace App\DTO;

use App\Security\PasswordPolicy;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class RegisterRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 100)]
    public ?string $firstName = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 100)]
    public ?string $lastName = null;

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public ?string $email = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 128)]
    #[Assert\Regex(pattern: '/^(?=.*[a-zA-Z])(?=.*\d).+$/', message: 'Le mot de passe doit contenir au moins une lettre et un chiffre.')]
    public ?string $password = null;

    #[Assert\Length(max: 30)]
    public ?string $phone = null;

    #[Assert\Choice(choices: ['fr', 'en', 'ar'])]
    public string $locale = 'fr';

    #[Assert\Callback]
    public function validatePasswordStrength(ExecutionContextInterface $context): void
    {
        PasswordPolicy::validate($this->password, $context, 'password', $this->email);
    }
}
