<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Ticket;
use App\Enum\Priority;
use App\Enum\TicketStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ticket>
 */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function createFilteredQueryBuilder(array $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.assignedTechnician', 'tech')
            ->leftJoin('t.device', 'd')
            ->addSelect('tech', 'd');

        if (isset($filters['status'])) {
            $status = TicketStatus::tryFrom($filters['status']);
            if ($status !== null) {
                $qb->andWhere('t.status = :status')->setParameter('status', $status);
            }
        }

        if (isset($filters['priority'])) {
            $priority = Priority::tryFrom($filters['priority']);
            if ($priority !== null) {
                $qb->andWhere('t.priority = :priority')->setParameter('priority', $priority);
            }
        }

        if (isset($filters['serialNumber']) && $filters['serialNumber'] !== '') {
            $qb->andWhere('d.serialNumber LIKE :serialNumber')
                ->setParameter('serialNumber', '%' . $filters['serialNumber'] . '%');
        }

        $sort = $filters['sort'] ?? 'createdAt_desc';
        match ($sort) {
            'createdAt_asc'   => $qb->orderBy('t.createdAt', 'ASC'),
            'priority_asc'    => $qb->orderBy('t.priority', 'ASC'),
            'priority_desc'   => $qb->orderBy('t.priority', 'DESC'),
            default           => $qb->orderBy('t.createdAt', 'DESC'),
        };

        return $qb;
    }
}
