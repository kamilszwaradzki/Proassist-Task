<?php

declare(strict_types=1);

namespace App\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\TechnicianPerformance;
use App\Enum\TicketStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @implements ProviderInterface<TechnicianPerformance>
 */
final class TechnicianPerformanceProvider implements ProviderInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    /**
     * @return list<TechnicianPerformance>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        /*
         * Single optimized native SQL query: LEFT JOIN aggregation with AVG on
         * epoch difference. No N+1, no loading entity collections into PHP.
         * Native SQL is used because DQL lacks cross-platform date-diff aggregation.
         */
        $sql = <<<'SQL'
            SELECT
                tech.id                                                          AS "technicianId",
                tech.first_name                                                  AS "firstName",
                tech.last_name                                                   AS "lastName",
                COUNT(t.id)                                                      AS "closedTickets",
                COALESCE(
                    AVG(
                        EXTRACT(EPOCH FROM (t.closed_at - t.created_at)) / 3600.0
                    ),
                    0
                )                                                                AS "averageClosingTimeHours"
            FROM technician tech
            LEFT JOIN ticket t
                ON  t.assigned_technician_id = tech.id
                AND t.status = :status
                AND t.closed_at IS NOT NULL
            GROUP BY tech.id, tech.first_name, tech.last_name
            ORDER BY "closedTickets" DESC
        SQL;

        $rows = $this->em->getConnection()
            ->executeQuery($sql, ['status' => TicketStatus::DONE->value])
            ->fetchAllAssociative();

        return array_map(
            static fn (array $row) => new TechnicianPerformance(
                technicianId: (int) $row['technicianId'],
                name: trim($row['firstName'] . ' ' . $row['lastName']),
                closedTickets: (int) $row['closedTickets'],
                averageClosingTimeHours: round((float) ($row['averageClosingTimeHours'] ?? 0.0), 2),
            ),
            $rows
        );
    }
}
