<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MerchantStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_merchant_user', columns: ['user_id'])]
class Merchant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['admin:read', 'user:read'])]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'merchant', targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['admin:read'])]
    private User $user;

    #[ORM\Column(type: 'string', enumType: MerchantStatus::class)]
    #[Groups(['admin:read', 'merchant:read', 'user:read'])]
    private MerchantStatus $status = MerchantStatus::Pending;

    #[ORM\Column(length: 255)]
    #[Groups(['admin:read', 'user:read'])]
    private string $companyName = '';

    #[ORM\Column(length: 120, nullable: true)]
    #[Groups(['admin:read'])]
    private ?string $city = null;

    #[ORM\Column(length: 30, nullable: true)]
    #[Groups(['admin:read'])]
    private ?string $phone = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $taxId = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $message = null;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['admin:read'])]
    private \DateTimeImmutable $submittedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $reviewedAt = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $reviewNote = null;

    public function __construct()
    {
        $this->submittedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStatus(): MerchantStatus
    {
        return $this->status;
    }

    public function setStatus(MerchantStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isApproved(): bool
    {
        return $this->status === MerchantStatus::Approved;
    }

    public function getCompanyName(): string
    {
        return $this->companyName;
    }

    public function setCompanyName(string $companyName): static
    {
        $this->companyName = trim($companyName);

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = null === $city ? null : trim($city);

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = null === $phone ? null : trim($phone);

        return $this;
    }

    public function getTaxId(): ?string
    {
        return $this->taxId;
    }

    public function setTaxId(?string $taxId): static
    {
        $this->taxId = $taxId;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getSubmittedAt(): \DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function getReviewedAt(): ?\DateTimeImmutable
    {
        return $this->reviewedAt;
    }

    public function review(MerchantStatus $status, ?string $note): static
    {
        $this->status = $status;
        $this->reviewedAt = new \DateTimeImmutable();
        $this->reviewNote = $note;

        return $this;
    }

    public function getReviewNote(): ?string
    {
        return $this->reviewNote;
    }
}
