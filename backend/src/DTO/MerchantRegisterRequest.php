<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class MerchantRegisterRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 255)]
    public ?string $companyName = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(min: 2, max: 120)]
    public ?string $city = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(min: 8, max: 30)]
    public ?string $phone = null;

    #[Assert\Length(max: 30)]
    public ?string $taxId = null;

    #[Assert\Length(max: 500)]
    public ?string $message = null;
}
