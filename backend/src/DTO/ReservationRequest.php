<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class ReservationRequest extends AbstractRequest
{
    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $basketId = null;

    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $quantity = 1;

    public mixed $pickupSlotId = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(min: 2, max: 180)]
    public ?string $customerName = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(min: 2, max: 120)]
    public ?string $customerCity = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(min: 8, max: 30)]
    public ?string $customerPhone = null;

    #[Assert\Choice(choices: ['CASH_ON_PICKUP'])]
    public string $paymentMethod = 'CASH_ON_PICKUP';
}
