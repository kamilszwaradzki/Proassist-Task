<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Enum\TicketStatus;
use App\Exception\InvalidStatusTransitionException;
use App\Workflow\TicketStatusWorkflow;
use PHPUnit\Framework\TestCase;

final class TicketStatusWorkflowTest extends TestCase
{
    private TicketStatusWorkflow $workflow;

    protected function setUp(): void
    {
        $this->workflow = new TicketStatusWorkflow();
    }

    /**
     * @dataProvider allowedTransitionsProvider
     */
    public function testAllowedTransition(TicketStatus $from, TicketStatus $to): void
    {
        $this->assertTrue($this->workflow->canTransition($from, $to));
    }

    /**
     * @return iterable<array{TicketStatus, TicketStatus}>
     */
    public static function allowedTransitionsProvider(): iterable
    {
        yield 'NEW -> ASSIGNED'        => [TicketStatus::NEW,         TicketStatus::ASSIGNED];
        yield 'NEW -> CANCELLED'       => [TicketStatus::NEW,         TicketStatus::CANCELLED];
        yield 'ASSIGNED -> IN_PROGRESS' => [TicketStatus::ASSIGNED,   TicketStatus::IN_PROGRESS];
        yield 'ASSIGNED -> CANCELLED'  => [TicketStatus::ASSIGNED,    TicketStatus::CANCELLED];
        yield 'IN_PROGRESS -> DONE'    => [TicketStatus::IN_PROGRESS, TicketStatus::DONE];
        yield 'IN_PROGRESS -> CANCELLED' => [TicketStatus::IN_PROGRESS, TicketStatus::CANCELLED];
    }

    /**
     * @dataProvider forbiddenTransitionsProvider
     */
    public function testForbiddenTransition(TicketStatus $from, TicketStatus $to): void
    {
        $this->assertFalse($this->workflow->canTransition($from, $to));
    }

    /**
     * @return iterable<array{TicketStatus, TicketStatus}>
     */
    public static function forbiddenTransitionsProvider(): iterable
    {
        yield 'DONE -> anything'       => [TicketStatus::DONE,      TicketStatus::NEW];
        yield 'CANCELLED -> anything'  => [TicketStatus::CANCELLED, TicketStatus::ASSIGNED];
        yield 'NEW -> DONE directly'   => [TicketStatus::NEW,       TicketStatus::DONE];
        yield 'NEW -> IN_PROGRESS'     => [TicketStatus::NEW,       TicketStatus::IN_PROGRESS];
        yield 'ASSIGNED -> DONE'       => [TicketStatus::ASSIGNED,  TicketStatus::DONE];
    }

    public function testAssertCanTransitionThrowsOnForbiddenTransition(): void
    {
        $this->expectException(InvalidStatusTransitionException::class);
        $this->expectExceptionCode(422);

        $this->workflow->assertCanTransition(TicketStatus::DONE, TicketStatus::NEW);
    }

    public function testGetAllowedTransitionsReturnsCorrectSet(): void
    {
        $allowed = $this->workflow->getAllowedTransitions(TicketStatus::IN_PROGRESS);

        $this->assertContains(TicketStatus::DONE, $allowed);
        $this->assertContains(TicketStatus::CANCELLED, $allowed);
        $this->assertCount(2, $allowed);
    }
}
