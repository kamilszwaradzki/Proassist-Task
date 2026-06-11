<?php

declare(strict_types=1);

namespace App\Message;

final class TicketClosedMessage
{
    public function __construct(
        public readonly int $ticketId,
    ) {}
}
