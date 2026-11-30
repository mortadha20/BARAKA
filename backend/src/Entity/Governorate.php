<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
class Governorate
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
    private string $nameAr = '';

    #[ORM\Column(length: 100)]
    #[Groups(['catalog:read'])]
    private string $nameEn = '';

    #[ORM\Column(length: 10, unique: true)]
    #[Groups(['catalog:read'])]
    private string $code = '';

    /** @var Collection<int, City> */
    #[ORM\OneToMany(mappedBy: 'governorate', targetEntity: City::class, cascade: ['persist', 'remove'])]
    private Collection $cities;

    public function __construct()
    {
        $this->cities = new ArrayCollection();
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

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    /** @return Collection<int, City> */
    public function getCities(): Collection
    {
        return $this->cities;
    }
}
