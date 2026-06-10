<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\TicketStatus;
use App\Repository\TicketHistoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TicketHistoryRepository::class)]
class TicketHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Ticket::class, inversedBy: 'history')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ticket $ticket = null;

    #[ORM\Column(enumType: TicketStatus::class, nullable: true)]
    #[Groups(['ticket:read'])]
    private ?TicketStatus $oldStatus = null;

    #[ORM\Column(enumType: TicketStatus::class)]
    #[Groups(['ticket:read'])]
    private TicketStatus $newStatus;

    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private \DateTimeImmutable $changedAt;

    #[ORM\Column(length: 180)]
    #[Groups(['ticket:read'])]
    private string $changedBy = '';

    public function __construct()
    {
        $this->changedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTicket(): ?Ticket
    {
        return $this->ticket;
    }

    public function setTicket(?Ticket $ticket): static
    {
        $this->ticket = $ticket;

        return $this;
    }

    public function getOldStatus(): ?TicketStatus
    {
        return $this->oldStatus;
    }

    public function setOldStatus(?TicketStatus $oldStatus): static
    {
        $this->oldStatus = $oldStatus;

        return $this;
    }

    public function getNewStatus(): TicketStatus
    {
        return $this->newStatus;
    }

    public function setNewStatus(TicketStatus $newStatus): static
    {
        $this->newStatus = $newStatus;

        return $this;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }

    public function getChangedBy(): string
    {
        return $this->changedBy;
    }

    public function setChangedBy(string $changedBy): static
    {
        $this->changedBy = $changedBy;

        return $this;
    }
}
