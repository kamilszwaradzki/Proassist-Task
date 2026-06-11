<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\TicketClosedMessage;
use App\Repository\TicketRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class TicketClosedHandler
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(TicketClosedMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);

        if ($ticket === null) {
            $this->logger->warning('TicketClosedHandler: ticket #{id} not found', ['id' => $message->ticketId]);

            return;
        }

        $technician = $ticket->getAssignedTechnician();
        $email = $technician?->getEmail() ?? 'unknown';

        // Simulate sending notification email
        $this->logger->info(
            '[EMAIL SIMULATED] Ticket #{id} closed — notification sent to {email}',
            [
                'id'    => $ticket->getId(),
                'title' => $ticket->getTitle(),
                'email' => $email,
            ]
        );
    }
}
