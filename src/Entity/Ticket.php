<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\Input\AssignTicketInput;
use App\Enum\Priority;
use App\Enum\TicketStatus;
use App\Repository\TicketRepository;
use App\State\Processor\AssignTicketProcessor;
use App\State\Processor\TicketPersistProcessor;
use App\State\Provider\TicketListProvider;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TicketRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new GetCollection(
            provider: TicketListProvider::class,
            security: "is_granted('ROLE_TECHNICIAN')",
            openapiContext: [
                'parameters' => [
                    ['name' => 'status',       'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['NEW', 'ASSIGNED', 'IN_PROGRESS', 'DONE', 'CANCELLED']]],
                    ['name' => 'priority',     'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['LOW', 'MEDIUM', 'HIGH', 'CRITICAL']]],
                    ['name' => 'serialNumber', 'in' => 'query', 'schema' => ['type' => 'string']],
                    ['name' => 'sort',         'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['createdAt_asc', 'createdAt_desc', 'priority_asc', 'priority_desc']]],
                    ['name' => 'page',         'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 1]],
                    ['name' => 'itemsPerPage', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 20]],
                ],
            ],
        ),
        new Get(
            security: "is_granted('ROLE_TECHNICIAN')",
        ),
        new Post(
            processor: TicketPersistProcessor::class,
            security: "is_granted('ROLE_TECHNICIAN')",
        ),
        new Patch(
            processor: TicketPersistProcessor::class,
            security: "is_granted('EDIT', object)",
        ),
        new Post(
            uriTemplate: '/tickets/{id}/assign',
            input: AssignTicketInput::class,
            processor: AssignTicketProcessor::class,
            security: "is_granted('ROLE_ADMIN')",
            name: 'ticket_assign',
            openapiContext: [
                'summary'     => 'Assign a technician to a ticket',
                'description' => 'Assigns an active technician to the ticket and transitions status to ASSIGNED.',
                'requestBody' => [
                    'content' => [
                        'application/json' => [
                            'schema' => [
                                'type'       => 'object',
                                'required'   => ['technicianId'],
                                'properties' => [
                                    'technicianId' => ['type' => 'integer', 'example' => 1],
                                ],
                            ],
                        ],
                    ],
                ],
                'responses' => [
                    '200' => ['description' => 'Ticket assigned successfully'],
                    '404' => ['description' => 'Ticket or technician not found'],
                    '422' => ['description' => 'Technician is inactive or invalid transition'],
                ],
            ],
        ),
    ],
    normalizationContext: ['groups' => ['ticket:read']],
    denormalizationContext: ['groups' => ['ticket:write']],
)]
class Ticket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['ticket:read', 'ticket:write'])]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 255)]
    private string $title = '';

    #[ORM\Column(type: 'text')]
    #[Groups(['ticket:read', 'ticket:write'])]
    #[Assert\NotBlank]
    #[Assert\Length(min: 10)]
    private string $description = '';

    #[ORM\Column(enumType: Priority::class)]
    #[Groups(['ticket:read', 'ticket:write'])]
    #[Assert\NotNull]
    private Priority $priority = Priority::MEDIUM;

    #[ORM\Column(enumType: TicketStatus::class)]
    #[Groups(['ticket:read'])]
    private TicketStatus $status = TicketStatus::NEW;

    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['ticket:read'])]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(nullable: true)]
    #[Groups(['ticket:read'])]
    private ?\DateTimeImmutable $closedAt = null;

    #[ORM\ManyToOne(targetEntity: Technician::class, inversedBy: 'tickets')]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['ticket:read'])]
    private ?Technician $assignedTechnician = null;

    #[ORM\ManyToOne(targetEntity: Device::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['ticket:read', 'ticket:write'])]
    #[Assert\NotNull]
    private ?Device $device = null;

    /** @var Collection<int, TicketHistory> */
    #[ORM\OneToMany(targetEntity: TicketHistory::class, mappedBy: 'ticket', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['changedAt' => 'DESC'])]
    #[Groups(['ticket:read'])]
    private Collection $history;

    public function __construct()
    {
        $this->history = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function preUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPriority(): Priority
    {
        return $this->priority;
    }

    public function setPriority(Priority $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    public function getStatus(): TicketStatus
    {
        return $this->status;
    }

    public function setStatus(TicketStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function setClosedAt(?\DateTimeImmutable $closedAt): static
    {
        $this->closedAt = $closedAt;

        return $this;
    }

    public function getAssignedTechnician(): ?Technician
    {
        return $this->assignedTechnician;
    }

    public function setAssignedTechnician(?Technician $assignedTechnician): static
    {
        $this->assignedTechnician = $assignedTechnician;

        return $this;
    }

    public function getDevice(): ?Device
    {
        return $this->device;
    }

    public function setDevice(?Device $device): static
    {
        $this->device = $device;

        return $this;
    }

    /** @return Collection<int, TicketHistory> */
    public function getHistory(): Collection
    {
        return $this->history;
    }

    public function addHistory(TicketHistory $history): static
    {
        if (!$this->history->contains($history)) {
            $this->history->add($history);
            $history->setTicket($this);
        }

        return $this;
    }
}
