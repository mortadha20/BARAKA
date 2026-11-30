<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_basket_business', columns: ['business_id'])]
#[ORM\Index(name: 'idx_basket_active', columns: ['is_active'])]
#[ORM\Index(name: 'idx_basket_pickup', columns: ['pickup_start', 'pickup_end'])]
class Basket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read', 'reservation:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'baskets', targetEntity: Business::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['basket:read'])]
    private Business $business;

    #[ORM\Column(length: 180)]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private string $title = '';

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket'])]
    private ?string $description = null;

    #[ORM\Column]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private int $originalPrice = 0;

    #[ORM\Column]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private int $price = 0;

    #[ORM\Column]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private int $quantityTotal = 0;

    #[ORM\Column]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private int $quantityAvailable = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private \DateTimeImmutable $pickupStart;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private \DateTimeImmutable $pickupEnd;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket'])]
    private ?string $imagePath = null;

    #[ORM\Column]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket', 'admin:read'])]
    private bool $isActive = true;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, BasketImage> */
    #[ORM\OneToMany(mappedBy: 'basket', targetEntity: BasketImage::class, cascade: ['persist', 'remove'])]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket'])]
    private Collection $images;

    /** @var Collection<int, PickupSlot> */
    #[ORM\OneToMany(mappedBy: 'basket', targetEntity: PickupSlot::class, cascade: ['persist', 'remove'])]
    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket'])]
    private Collection $slots;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'basket', targetEntity: Reservation::class)]
    private Collection $reservations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $start = new \DateTimeImmutable('+1 day 18:00');
        $this->pickupStart = $start;
        $this->pickupEnd = $start->modify('+1 hour');
        $this->images = new ArrayCollection();
        $this->slots = new ArrayCollection();
        $this->reservations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBusiness(): Business
    {
        return $this->business;
    }

    /** @return array{id: int|null, name: string, city: string} */
    #[Groups(['reservation:basket'])]
    public function getBusinessSummary(): array
    {
        return [
            'id' => $this->business->getId(),
            'name' => $this->business->getName(),
            'city' => $this->business->getCity()->getName(),
        ];
    }

    public function setBusiness(Business $business): static
    {
        $this->business = $business;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getOriginalPrice(): int
    {
        return $this->originalPrice;
    }

    public function setOriginalPrice(int $originalPrice): static
    {
        $this->originalPrice = $originalPrice;

        return $this;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): static
    {
        $this->price = $price;

        return $this;
    }

    #[Groups(['basket:read', 'business:read', 'business:basket', 'reservation:basket'])]
    public function getDiscountPercent(): int
    {
        if ($this->originalPrice <= 0) {
            return 0;
        }

        return (int) round((1 - $this->price / $this->originalPrice) * 100);
    }

    public function getQuantityTotal(): int
    {
        return $this->quantityTotal;
    }

    public function setQuantityTotal(int $quantityTotal): static
    {
        $this->quantityTotal = $quantityTotal;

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

    public function getPickupStart(): \DateTimeImmutable
    {
        return $this->pickupStart;
    }

    public function setPickupStart(\DateTimeImmutable $pickupStart): static
    {
        $this->pickupStart = $pickupStart;

        return $this;
    }

    public function getPickupEnd(): \DateTimeImmutable
    {
        return $this->pickupEnd;
    }

    public function setPickupEnd(\DateTimeImmutable $pickupEnd): static
    {
        $this->pickupEnd = $pickupEnd;

        return $this;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function setImagePath(?string $imagePath): static
    {
        $this->imagePath = $imagePath;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function isReservableAt(\DateTimeImmutable $now): bool
    {
        return $this->isActive
            && $this->quantityAvailable > 0
            && $this->pickupEnd > $now;
    }

    public function touch(): static
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    /** @return Collection<int, BasketImage> */
    public function getImages(): Collection
    {
        return $this->images;
    }

    /** @return Collection<int, PickupSlot> */
    public function getSlots(): Collection
    {
        return $this->slots;
    }

    public function clearSlots(): void
    {
        $this->slots->clear();
    }

    public function addSlot(PickupSlot $slot): static
    {
        $slot->setBasket($this);
        $this->slots->add($slot);

        return $this;
    }

    public function getBestSlot(): ?PickupSlot
    {
        $slots = $this->slots->filter(static fn (PickupSlot $slot): bool => $slot->getQuantityAvailable() > 0);
        $sorted = iterator_to_array($slots);
        usort($sorted, static fn (PickupSlot $a, PickupSlot $b): int => $a->getStartsAt() <=> $b->getStartsAt());

        return $sorted[0] ?? null;
    }
}
