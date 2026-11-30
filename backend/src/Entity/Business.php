<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_business_city', columns: ['city_id'])]
#[ORM\Index(name: 'idx_business_category', columns: ['category_id'])]
#[ORM\Index(name: 'idx_business_active', columns: ['is_active'])]
#[ORM\UniqueConstraint(name: 'uniq_business_slug', columns: ['slug'])]
class Business
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['business:read', 'basket:read', 'reservation:basket', 'basket:read', 'admin:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Merchant::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Merchant $merchant;

    #[ORM\ManyToOne(inversedBy: 'businesses', targetEntity: FoodCategory::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket', 'admin:read', 'catalog:read'])]
    private FoodCategory $category;

    #[ORM\ManyToOne(targetEntity: City::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket', 'admin:read', 'catalog:read'])]
    private City $city;

    #[ORM\Column(length: 180)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket', 'basket:read', 'admin:read'])]
    private string $name = '';

    #[ORM\Column(length: 190)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private string $slug = '';

    #[ORM\Column(type: 'text')]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private string $description = '';

    #[ORM\Column(length: 255)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private string $address = '';

    #[ORM\Column(type: 'float', nullable: true)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private ?float $latitude = null;

    #[ORM\Column(type: 'float', nullable: true)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private ?float $longitude = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private ?string $logoPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private ?string $coverPath = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private ?string $pickupInstructions = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private ?string $phone = null;

    #[ORM\Column]
    #[Groups(['business:read', 'basket:read', 'reservation:basket', 'admin:read'])]
    private bool $isActive = true;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private ?\DateTimeImmutable $verifiedAt = null;

    #[ORM\Column(type: 'float')]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private float $ratingAvg = 0;

    #[ORM\Column]
    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    private int $ratingCount = 0;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, Basket> */
    #[ORM\OneToMany(mappedBy: 'business', targetEntity: Basket::class, cascade: ['persist', 'remove'])]
    #[Groups(['business:read'])]
    private Collection $baskets;

    /** @var Collection<int, Review> */
    #[ORM\OneToMany(mappedBy: 'business', targetEntity: Review::class)]
    private Collection $reviews;

    /** @var Collection<int, Favorite> */
    #[ORM\OneToMany(mappedBy: 'business', targetEntity: Favorite::class)]
    private Collection $favorites;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->baskets = new ArrayCollection();
        $this->reviews = new ArrayCollection();
        $this->favorites = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMerchant(): Merchant
    {
        return $this->merchant;
    }

    public function setMerchant(Merchant $merchant): static
    {
        $this->merchant = $merchant;

        return $this;
    }

    public function getCategory(): FoodCategory
    {
        return $this->category;
    }

    public function setCategory(FoodCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getCity(): City
    {
        return $this->city;
    }

    public function setCity(City $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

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

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);

        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = trim($address);

        return $this;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getLogoPath(): ?string
    {
        return $this->logoPath;
    }

    public function setLogoPath(?string $logoPath): static
    {
        $this->logoPath = $logoPath;

        return $this;
    }

    public function getCoverPath(): ?string
    {
        return $this->coverPath;
    }

    public function setCoverPath(?string $coverPath): static
    {
        $this->coverPath = $coverPath;

        return $this;
    }

    public function getPickupInstructions(): ?string
    {
        return $this->pickupInstructions;
    }

    public function setPickupInstructions(?string $pickupInstructions): static
    {
        $this->pickupInstructions = $pickupInstructions;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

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

    public function getVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->verifiedAt;
    }

    public function setVerifiedAt(?\DateTimeImmutable $verifiedAt): static
    {
        $this->verifiedAt = $verifiedAt;

        return $this;
    }

    #[Groups(['business:read', 'basket:read', 'reservation:basket'])]
    public function isVerified(): bool
    {
        return null !== $this->verifiedAt;
    }

    public function getRatingAvg(): float
    {
        return $this->ratingAvg;
    }

    public function getRatingCount(): int
    {
        return $this->ratingCount;
    }

    public function recalculateRating(float $average, int $count): static
    {
        $this->ratingAvg = round($average, 2);
        $this->ratingCount = $count;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function touch(): static
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    /** @return Collection<int, Basket> */
    public function getBaskets(): Collection
    {
        return $this->baskets;
    }
}
