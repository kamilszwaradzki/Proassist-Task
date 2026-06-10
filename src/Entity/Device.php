<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\DeviceRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DeviceRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['serialNumber'], message: 'Serial number already exists.')]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_TECHNICIAN')",
        ),
        new Get(
            security: "is_granted('ROLE_TECHNICIAN')",
        ),
        new Post(
            security: "is_granted('ROLE_ADMIN')",
        ),
        new Patch(
            security: "is_granted('ROLE_ADMIN')",
        ),
    ],
    normalizationContext: ['groups' => ['device:read']],
    denormalizationContext: ['groups' => ['device:write']],
)]
class Device
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['device:read', 'ticket:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Groups(['device:read', 'device:write', 'ticket:read'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private string $serialNumber = '';

    #[ORM\Column(length: 200)]
    #[Groups(['device:read', 'device:write', 'ticket:read'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    private string $model = '';

    #[ORM\Column(length: 200)]
    #[Groups(['device:read', 'device:write', 'ticket:read'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    private string $customerName = '';

    #[ORM\Column]
    #[Groups(['device:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\PrePersist]
    public function prePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSerialNumber(): string
    {
        return $this->serialNumber;
    }

    public function setSerialNumber(string $serialNumber): static
    {
        $this->serialNumber = $serialNumber;

        return $this;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function setModel(string $model): static
    {
        $this->model = $model;

        return $this;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    public function setCustomerName(string $customerName): static
    {
        $this->customerName = $customerName;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
