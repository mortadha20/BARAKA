<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_payment_status', columns: ['status'])]
#[ORM\UniqueConstraint(name: 'uniq_payment_reference', columns: ['gateway_reference'])]
class Payment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['payment:read'])]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'payment', targetEntity: Reservation::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Reservation $reservation;

    #[ORM\Column(length: 36, unique: true)]
    #[Groups(['payment:read'])]
    private string $reference = '';

    #[ORM\Column]
    #[Groups(['payment:read'])]
    private int $amount = 0;

    #[ORM\Column(length: 3)]
    #[Groups(['payment:read'])]
    private string $currency = 'TND';

    #[ORM\Column(type: 'string', enumType: PaymentMethod::class)]
    #[Groups(['payment:read'])]
    private PaymentMethod $method = PaymentMethod::CashOnPickup;

    #[ORM\Column(type: 'string', enumType: PaymentStatus::class)]
    #[Groups(['payment:read'])]
    private PaymentStatus $status = PaymentStatus::Unpaid;

    #[ORM\Column(length: 128, nullable: true)]
    #[Groups(['payment:read'])]
    private ?string $gatewayReference = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $webhookSignature = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['payment:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    #[Groups(['payment:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReservation(): Reservation
    {
        return $this->reservation;
    }

    #[Groups(['payment:read'])]
    public function getReservationReference(): string
    {
        return $this->reservation->getReference();
    }

    public function setReservation(Reservation $reservation): static
    {
        $this->reservation = $reservation;

        return $this;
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

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function setAmount(int $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getMethod(): PaymentMethod
    {
        return $this->method;
    }

    public function setMethod(PaymentMethod $method): static
    {
        $this->method = $method;

        return $this;
    }

    public function getStatus(): PaymentStatus
    {
        return $this->status;
    }

    public function setStatus(PaymentStatus $status): static
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getGatewayReference(): ?string
    {
        return $this->gatewayReference;
    }

    public function setGatewayReference(?string $gatewayReference): static
    {
        $this->gatewayReference = $gatewayReference;

        return $this;
    }

    public function getWebhookSignature(): ?string
    {
        return $this->webhookSignature;
    }

    public function setWebhookSignature(?string $signature): static
    {
        $this->webhookSignature = $signature;

        return $this;
    }
}
