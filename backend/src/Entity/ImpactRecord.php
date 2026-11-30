<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_impact_date', columns: ['recorded_at'])]
class ImpactRecord
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['impact:read', 'admin:read'])]
    private ?int $id = null;

    #[ORM\Column(type: 'date_immutable')]
    #[Groups(['impact:read', 'admin:read'])]
    private \DateTimeImmutable $recordedAt;

    #[ORM\Column]
    #[Groups(['impact:read', 'admin:read'])]
    private int $mealsSaved = 0;

    #[ORM\Column]
    #[Groups(['impact:read', 'admin:read'])]
    private int $activeBusinesses = 0;

    #[ORM\Column]
    #[Groups(['impact:read', 'admin:read'])]
    private int $activeCustomers = 0;

    #[ORM\Column]
    #[Groups(['impact:read', 'admin:read'])]
    private int $co2SavedKg = 0;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['impact:read'])]
    private ?string $label = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->recordedAt = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRecordedAt(): \DateTimeImmutable
    {
        return $this->recordedAt;
    }

    public function setRecordedAt(\DateTimeImmutable $recordedAt): static
    {
        $this->recordedAt = $recordedAt;

        return $this;
    }

    public function getMealsSaved(): int
    {
        return $this->mealsSaved;
    }

    public function setMealsSaved(int $mealsSaved): static
    {
        $this->mealsSaved = $mealsSaved;

        return $this;
    }

    public function getActiveBusinesses(): int
    {
        return $this->activeBusinesses;
    }

    public function setActiveBusinesses(int $activeBusinesses): static
    {
        $this->activeBusinesses = $activeBusinesses;

        return $this;
    }

    public function getActiveCustomers(): int
    {
        return $this->activeCustomers;
    }

    public function setActiveCustomers(int $activeCustomers): static
    {
        $this->activeCustomers = $activeCustomers;

        return $this;
    }

    public function getCo2SavedKg(): int
    {
        return $this->co2SavedKg;
    }

    public function setCo2SavedKg(int $co2SavedKg): static
    {
        $this->co2SavedKg = $co2SavedKg;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): static
    {
        $this->label = $label;

        return $this;
    }
}
