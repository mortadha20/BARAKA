<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_basket_image_basket', columns: ['basket_id'])]
class BasketImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['basket:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'images', targetEntity: Basket::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Basket $basket;

    #[ORM\Column(length: 255)]
    #[Groups(['basket:read'])]
    private string $path = '';

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['basket:read'])]
    private ?string $alt = null;

    #[ORM\Column]
    #[Groups(['basket:read'])]
    private int $position = 0;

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

    public function getPath(): string
    {
        return $this->path;
    }

    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    public function setAlt(?string $alt): static
    {
        $this->alt = $alt;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }
}
