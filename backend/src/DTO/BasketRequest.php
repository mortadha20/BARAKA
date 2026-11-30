<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class BasketRequest extends AbstractRequest
{
    public mixed $businessId = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 180)]
    public ?string $title = null;

    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 2000)]
    public ?string $description = null;

    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $originalPrice = null;

    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $price = null;

    #[Assert\NotBlank]
    #[Assert\GreaterThan(0)]
    public mixed $quantityTotal = null;

    #[Assert\NotBlank]
    public ?string $pickupStart = null;

    #[Assert\NotBlank]
    public ?string $pickupEnd = null;

    #[Assert\Length(max: 255)]
    public ?string $imagePath = null;

    public bool $isActive = true;

    /** @var array<int, array<string, mixed>> */
    public array $slots = [];

    #[Assert\Callback]
    public function validatePrices(ExecutionContextInterface $context): void
    {
        if (null !== $this->price && null !== $this->originalPrice && (int) $this->price >= (int) $this->originalPrice) {
            $context->buildViolation('Le prix BARAKA doit être inférieur à la valeur estimée.')
                ->atPath('price')
                ->addViolation();
        }
    }
}
