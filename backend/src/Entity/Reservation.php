<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\PaymentMethod;
use App\Enum\ReservationStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_reservation_user', columns: ['user_id'])]
#[ORM\Index(name: 'idx_reservation_basket', columns: ['basket_id'])]
#[ORM\Index(name: 'idx_reservation_status', columns: ['status'])]
#[ORM\UniqueConstraint(name: 'uniq_reservation_reference', columns: ['reference'])]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['reservation:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 24, unique: true)]
    #[Groups(['reservation:read', 'admin:read'])]
    private string $reference = '';

    #[ORM\ManyToOne(inversedBy: 'reservations', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(inversedBy: 'reservations', targetEntity: Basket::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['reservation:read'])]
    private Basket $basket;

    #[ORM\ManyToOne(targetEntity: PickupSlot::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['reservation:read'])]
    private ?PickupSlot $slot = null;

    #[ORM\Column]
    #[Groups(['reservation:read'])]
    private int $quantity = 1;

    #[ORM\Column]
    #[Groups(['reservation:read'])]
    private int $unitPrice = 0;

    #[ORM\Column]
    #[Groups(['reservation:read'])]
    private int $totalAmount = 0;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['reservation:merchant'])]
    private ?string $customerName = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Groups(['reservation:merchant'])]
    private ?string $customerCity = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Groups(['reservation:merchant'])]
    private ?string $customerPhone = null;

    #[ORM\Column(type: 'string', enumType: ReservationStatus::class)]
    #[Groups(['reservation:read', 'admin:read'])]
    private ReservationStatus $status = ReservationStatus::Pending;

    #[ORM\Column(type: 'string', enumType: PaymentMethod::class)]
    #[Groups(['reservation:read'])]
    private PaymentMethod $paymentMethod = PaymentMethod::CashOnPickup;

    #[ORM\Column(length: 12)]
    #[Groups(['reservation:read'])]
    private string $pickupCode = '';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['reservation:read'])]
    private \DateTimeImmutable $pickupStart;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['reservation:read'])]
    private \DateTimeImmutable $pickupEnd;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['reservation:read'])]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['reservation:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['reservation:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToOne(mappedBy: 'reservation', targetEntity: Payment::class, cascade: ['persist', 'remove'])]
    #[Groups(['reservation:read'])]
    private ?Payment $payment = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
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

    public function getSlot(): ?PickupSlot
    {
        return $this->slot;
    }

    public function setSlot(?PickupSlot $slot): static
    {
        $this->slot = $slot;

        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnitPrice(): int
    {
        return $this->unitPrice;
    }

    public function setUnitPrice(int $unitPrice): static
    {
        $this->unitPrice = $unitPrice;

        return $this;
    }

    public function getTotalAmount(): int
    {
        return $this->totalAmount;
    }

    public function setTotalAmount(int $totalAmount): static
    {
        $this->totalAmount = $totalAmount;

        return $this;
    }

    public function getCustomerName(): ?string
    {
        return $this->customerName;
    }

    public function setCustomerName(?string $customerName): static
    {
        $this->customerName = null === $customerName ? null : trim($customerName);

        return $this;
    }

    public function getCustomerCity(): ?string
    {
        return $this->customerCity;
    }

    public function setCustomerCity(?string $customerCity): static
    {
        $this->customerCity = null === $customerCity ? null : trim($customerCity);

        return $this;
    }

    public function getCustomerPhone(): ?string
    {
        return $this->customerPhone;
    }

    public function setCustomerPhone(?string $customerPhone): static
    {
        $this->customerPhone = null === $customerPhone ? null : trim($customerPhone);

        return $this;
    }

    public function getStatus(): ReservationStatus
    {
        return $this->status;
    }

    public function setStatus(ReservationStatus $status): static
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getPaymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(PaymentMethod $paymentMethod): static
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }

    public function getPickupCode(): string
    {
        return $this->pickupCode;
    }

    public function setPickupCode(string $pickupCode): static
    {
        $this->pickupCode = $pickupCode;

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

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function getPayment(): ?Payment
    {
        return $this->payment;
    }

    public function setPayment(?Payment $payment): static
    {
        $this->payment = $payment;

        return $this;
    }

    public function belongsTo(User $user): bool
    {
        return $this->user->getId() === $user->getId();
    }

    public function isManagedBy(Merchant $merchant): bool
    {
        return $this->basket->getBusiness()->getMerchant()->getId() === $merchant->getId();
    }
}
