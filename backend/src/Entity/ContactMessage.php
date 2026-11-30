<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ContactStatus;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Index(name: 'idx_contact_status', columns: ['status'])]
class ContactMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['admin:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Groups(['admin:read'])]
    private string $name = '';

    #[ORM\Column(length: 180)]
    #[Groups(['admin:read'])]
    private string $email = '';

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['admin:read'])]
    private ?string $subject = null;

    #[ORM\Column(type: 'text')]
    #[Groups(['admin:read'])]
    private string $body = '';

    #[ORM\Column(type: 'string', enumType: ContactStatus::class)]
    #[Groups(['admin:read'])]
    private ContactStatus $status = ContactStatus::Open;

    #[ORM\Column(length: 5)]
    private string $locale = 'fr';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['admin:read'])]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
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

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = strtolower(trim($email));

        return $this;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(?string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): static
    {
        $this->body = trim($body);

        return $this;
    }

    public function getStatus(): ContactStatus
    {
        return $this->status;
    }

    public function setStatus(ContactStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
