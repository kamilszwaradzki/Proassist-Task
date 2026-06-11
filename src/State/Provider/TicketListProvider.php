<?php

declare(strict_types=1);

namespace App\State\Provider;

use ApiPlatform\Doctrine\Orm\Paginator;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\Pagination\Pagination;
use ApiPlatform\State\ProviderInterface;
use App\Repository\TicketRepository;
use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;

/**
 * @implements ProviderInterface<\App\Entity\Ticket>
 */
final class TicketListProvider implements ProviderInterface
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly Pagination $pagination,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Paginator
    {
        $filters = $context['filters'] ?? [];

        $qb = $this->ticketRepository->createFilteredQueryBuilder($filters);

        $page  = $this->pagination->getPage($context);
        $limit = $this->pagination->getLimit($operation, $context);

        // Calculate offset from page number
        $offset = ($page - 1) * $limit;

        $qb->setFirstResult($offset)->setMaxResults($limit);

        $doctrinePaginator = new DoctrinePaginator($qb->getQuery(), fetchJoinCollection: true);

        return new Paginator($doctrinePaginator);
    }
}
