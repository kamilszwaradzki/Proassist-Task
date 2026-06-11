<?php

declare(strict_types=1);

namespace App\Dto\Input;

use Symfony\Component\Validator\Constraints as Assert;

final class AssignTicketInput
{
    #[Assert\NotNull(message: 'Technician ID is required.')]
    #[Assert\Positive(message: 'Technician ID must be a positive integer.')]
    public ?int $technicianId = null;
}
