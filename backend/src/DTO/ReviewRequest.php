<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ReviewRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Range(min: 1, max: 5)]
    public mixed $rating = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 2000)]
    public ?string $comment = null;
}
