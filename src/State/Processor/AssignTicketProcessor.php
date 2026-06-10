<?php

declare(strict_types=1);

namespace App\State\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\Input\AssignTicketInput;
use App\Entity\Ticket;
use App\Entity\TicketHistory;
use App\Enum\TicketStatus;
use App\Repository\TechnicianRepository;
use App\Repository\TicketRepository;
use App\Workflow\TicketStatusWorkflow;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\PreconditionFailedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * @implements ProcessorInterface<AssignTicketInput, Ticket>
 */
final class AssignTicketProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TicketRepository $ticketRepository,
        private readonly TechnicianRepository $technicianRepository,
        private readonly TicketStatusWorkflow $workflow,
        private readonly TokenStorageInterface $tokenStorage,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Ticket
    {
        /** @var AssignTicketInput $data */

        $ticketId = $uriVariables['id'] ?? null;
        $ticket = $this->ticketRepository->find($ticketId);

        if ($ticket === null) {
            throw new NotFoundHttpException(sprintf('Ticket #%s not found.', $ticketId));
        }

        $technician = $this->technicianRepository->find($data->technicianId);

        if ($technician === null) {
            throw new NotFoundHttpException(sprintf('Technician #%d not found.', $data->technicianId));
        }

        if (!$technician->isActive()) {
            throw new UnprocessableEntityHttpException(
                sprintf('Technician "%s" is not active.', $technician->getFullName())
            );
        }

        $previousStatus = $ticket->getStatus();
        $this->workflow->assertCanTransition($previousStatus, TicketStatus::ASSIGNED);

        $ticket->setAssignedTechnician($technician);
        $ticket->setStatus(TicketStatus::ASSIGNED);

        $changedBy = $this->tokenStorage->getToken()?->getUserIdentifier() ?? 'system';
        $history = new TicketHistory();
        $history->setOldStatus($previousStatus);
        $history->setNewStatus(TicketStatus::ASSIGNED);
        $history->setChangedBy($changedBy);
        $ticket->addHistory($history);

        try {
            $this->em->flush();
        } catch (OptimisticLockException) {
            throw new PreconditionFailedHttpException(
                'Conflict: ticket was modified by another request. Fetch the latest version and retry.'
            );
        }

        return $ticket;
    }
}
