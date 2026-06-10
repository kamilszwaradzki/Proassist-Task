<?php

declare(strict_types=1);

namespace App\State\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Ticket;
use App\Entity\TicketHistory;
use App\Enum\TicketStatus;
use App\Message\TicketClosedMessage;
use App\Workflow\TicketStatusWorkflow;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\HttpKernel\Exception\PreconditionFailedHttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * @implements ProcessorInterface<Ticket, Ticket>
 */
final class TicketPersistProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TicketStatusWorkflow $workflow,
        private readonly MessageBusInterface $bus,
        private readonly TokenStorageInterface $tokenStorage,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Ticket
    {
        /** @var Ticket $data */

        if ($operation instanceof Post) {
            $data->setStatus(TicketStatus::NEW);
            $this->createHistoryEntry($data, null, TicketStatus::NEW);
        } else {
            // PATCH — check if status changed
            /** @var Ticket|null $previous */
            $previous = $context['previous_data'] ?? null;

            if ($previous !== null && $previous->getStatus() !== $data->getStatus()) {
                $this->workflow->assertCanTransition($previous->getStatus(), $data->getStatus());
                $this->createHistoryEntry($data, $previous->getStatus(), $data->getStatus());

                if ($data->getStatus() === TicketStatus::DONE) {
                    $data->setClosedAt(new \DateTimeImmutable());
                    $this->bus->dispatch(new TicketClosedMessage((int) $data->getId()));
                }
            }
        }

        $this->em->persist($data);

        try {
            $this->em->flush();
        } catch (OptimisticLockException) {
            throw new PreconditionFailedHttpException(
                'Conflict: ticket was modified by another request. Fetch the latest version and retry.'
            );
        }

        return $data;
    }

    private function createHistoryEntry(Ticket $ticket, ?TicketStatus $oldStatus, TicketStatus $newStatus): void
    {
        $token = $this->tokenStorage->getToken();
        $changedBy = $token?->getUserIdentifier() ?? 'system';

        $history = new TicketHistory();
        $history->setOldStatus($oldStatus);
        $history->setNewStatus($newStatus);
        $history->setChangedBy($changedBy);

        $ticket->addHistory($history);
    }
}
