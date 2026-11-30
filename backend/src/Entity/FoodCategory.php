<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
class FoodCategory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['catalog:read', 'admin:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['catalog:read', 'admin:read'])]
    private string $name = '';

    #[ORM\Column(length: 100)]
    #[Groups(['catalog:read'])]
    private string $nameEn = '';

    #[ORM\Column(length: 100)]
    #[Groups(['catalog:read'])]
    private string $nameAr = '';

    #[ORM\Column(length: 120, unique: true)]
    #[Groups(['catalog:read'])]
    private string $slug = '';

    #[ORM\Column(length: 60)]
    #[Groups(['catalog:read'])]
    private string $icon = 'utensils';

    #[ORM\Column]
    #[Groups(['catalog:read'])]
    private int $position = 0;

    /** @var Collection<int, Business> */
    #[ORM\OneToMany(mappedBy: 'category', targetEntity: Business::class)]
    private Collection $businesses;

    public function __construct()
    {
        $this->businesses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getNameEn(): string
    {
        return $this->nameEn;
    }

    public function setNameEn(string $nameEn): static
    {
        $this->nameEn = $nameEn;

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

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): static
    {
        $this->icon = $icon;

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
