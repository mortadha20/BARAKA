<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ContactRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 120)]
    public ?string $name = null;

    #[Assert\NotBlank]
    #[Assert\Email]
    public ?string $email = null;

    #[Assert\Length(max: 180)]
    public ?string $subject = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 5000)]
    public ?string $body = null;

    #[Assert\Choice(choices: ['fr', 'en', 'ar'])]
    public string $locale = 'fr';
}
