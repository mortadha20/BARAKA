<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_slot_basket', columns: ['basket_id'])]
class PickupSlot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['basket:read', 'reservation:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'slots', targetEntity: Basket::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Basket $basket;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['basket:read', 'reservation:read'])]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['basket:read', 'reservation:read'])]
    private \DateTimeImmutable $endsAt;

    #[ORM\Column]
    #[Groups(['basket:read'])]
    private int $capacity = 0;

    #[ORM\Column]
    #[Groups(['basket:read'])]
    private int $quantityAvailable = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBasket(): Basket
    {
        return $this->basket;
    }

    public function setBasket(Basket $basket): static
    {
        $this->basket = $basket;

        return $this;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function setStartsAt(\DateTimeImmutable $startsAt): static
    {
        $this->startsAt = $startsAt;

        return $this;
    }

    public function getEndsAt(): \DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function setEndsAt(\DateTimeImmutable $endsAt): static
    {
        $this->endsAt = $endsAt;

        return $this;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function setCapacity(int $capacity): static
    {
        $this->capacity = $capacity;

        return $this;
    }

    public function getQuantityAvailable(): int
    {
        return $this->quantityAvailable;
    }

    public function setQuantityAvailable(int $quantityAvailable): static
    {
        $this->quantityAvailable = $quantityAvailable;

        return $this;
    }
}
