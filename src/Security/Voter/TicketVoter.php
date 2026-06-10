<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Ticket;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Governs who can edit a Ticket.
 *
 * ROLE_ADMIN  — can edit any ticket.
 * ROLE_TECHNICIAN — can edit only tickets assigned to them.
 *
 * @extends Voter<'EDIT', Ticket>
 */
final class TicketVoter extends Voter
{
    public const EDIT = 'EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::EDIT && $subject instanceof Ticket;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        /** @var User|null $user */
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        if (\in_array('ROLE_ADMIN', $token->getRoleNames(), true)) {
            return true;
        }

        /** @var Ticket $subject */
        $assignedTechnician = $subject->getAssignedTechnician();

        if ($assignedTechnician === null) {
            return false;
        }

        return $user->getTechnician()?->getId() === $assignedTechnician->getId();
    }
}
