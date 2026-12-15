<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class NewsletterRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public ?string $email = null;

    #[Assert\Choice(choices: ['fr', 'en', 'ar'])]
    public string $locale = 'fr';
}
