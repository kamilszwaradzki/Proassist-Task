<?php

declare(strict_types=1);

namespace App\Workflow;

use App\Enum\TicketStatus;
use App\Exception\InvalidStatusTransitionException;

final class TicketStatusWorkflow
{
    /** @var array<string, list<string>> */
    private const ALLOWED_TRANSITIONS = [
        TicketStatus::NEW->value        => [TicketStatus::ASSIGNED->value, TicketStatus::CANCELLED->value],
        TicketStatus::ASSIGNED->value   => [TicketStatus::IN_PROGRESS->value, TicketStatus::CANCELLED->value],
        TicketStatus::IN_PROGRESS->value => [TicketStatus::DONE->value, TicketStatus::CANCELLED->value],
        TicketStatus::DONE->value       => [],
        TicketStatus::CANCELLED->value  => [],
    ];

    public function canTransition(TicketStatus $from, TicketStatus $to): bool
    {
        return \in_array($to->value, self::ALLOWED_TRANSITIONS[$from->value] ?? [], true);
    }

    public function assertCanTransition(TicketStatus $from, TicketStatus $to): void
    {
        if (!$this->canTransition($from, $to)) {
            throw new InvalidStatusTransitionException($from, $to);
        }
    }

    /** @return list<TicketStatus> */
    public function getAllowedTransitions(TicketStatus $from): array
    {
        return array_map(
            static fn (string $value) => TicketStatus::from($value),
            self::ALLOWED_TRANSITIONS[$from->value] ?? []
        );
    }
}
