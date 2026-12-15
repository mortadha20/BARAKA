<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ProfileRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 100)]
    public ?string $firstName = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 100)]
    public ?string $lastName = null;

    #[Assert\Length(max: 30)]
    public ?string $phone = null;

    #[Assert\Choice(choices: ['fr', 'en', 'ar'])]
    public string $locale = 'fr';

    #[Assert\Length(max: 500)]
    public ?string $bio = null;

    #[Assert\Length(max: 120)]
    public ?string $city = null;
}
