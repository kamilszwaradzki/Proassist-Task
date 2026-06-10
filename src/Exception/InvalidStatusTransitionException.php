<?php

declare(strict_types=1);

namespace App\Exception;

use App\Enum\TicketStatus;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class InvalidStatusTransitionException extends UnprocessableEntityHttpException
{
    public function __construct(TicketStatus $from, TicketStatus $to)
    {
        parent::__construct(
            sprintf('Transition from "%s" to "%s" is not allowed.', $from->value, $to->value)
        );
    }
}
