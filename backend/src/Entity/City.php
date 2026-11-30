<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_city_governorate', columns: ['governorate_id'])]
class City
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['catalog:read', 'business:read', 'basket:read', 'reservation:basket', 'admin:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'cities', targetEntity: Governorate::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['catalog:read'])]
    private Governorate $governorate;

    #[ORM\Column(length: 100)]
    #[Groups(['catalog:read', 'business:read', 'basket:read', 'reservation:basket', 'admin:read'])]
    private string $name = '';

    #[ORM\Column(length: 100)]
    #[Groups(['catalog:read', 'business:read', 'basket:read', 'reservation:basket'])]
    private string $nameAr = '';

    #[ORM\Column(length: 100)]
    #[Groups(['catalog:read', 'business:read', 'basket:read', 'reservation:basket'])]
    private string $nameEn = '';

    #[ORM\Column(length: 120, unique: true)]
    #[Groups(['catalog:read', 'business:read', 'basket:read', 'reservation:basket'])]
    private string $slug = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGovernorate(): Governorate
    {
        return $this->governorate;
    }

    public function setGovernorate(Governorate $governorate): static
    {
        $this->governorate = $governorate;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getNameAr(): string
    {
        return $this->nameAr;
    }

    public function setNameAr(string $nameAr): static
    {
        $this->nameAr = $nameAr;

        return $this;
    }

    public function getNameEn(): string
    {
        return $this->nameEn;
    }

    public function setNameEn(string $nameEn): static
    {
        $this->nameEn = $nameEn;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }
}
