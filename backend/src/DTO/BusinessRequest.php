<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class BusinessRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 180)]
    public ?string $name = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 20, max: 5000)]
    public ?string $description = null;

    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $categoryId = null;

    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $cityId = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 255)]
    public ?string $address = null;

    public ?float $latitude = null;
    public ?float $longitude = null;

    #[Assert\Length(max: 255)]
    public ?string $logoPath = null;

    #[Assert\Length(max: 255)]
    public ?string $coverPath = null;

    #[Assert\Length(max: 500)]
    public ?string $pickupInstructions = null;

    #[Assert\Length(max: 30)]
    public ?string $phone = null;

    public bool $isActive = true;
}
