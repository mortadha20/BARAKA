<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class AddressRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    public ?string $label = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public ?string $street = null;

    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $cityId = null;

    public ?float $latitude = null;
    public ?float $longitude = null;
    public bool $isDefault = false;
}
