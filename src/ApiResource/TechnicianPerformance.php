<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation;
use App\State\Provider\TechnicianPerformanceProvider;

#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/reports/technicians-performance',
            provider: TechnicianPerformanceProvider::class,
            security: "is_granted('ROLE_ADMIN')",
            openapi: new Operation(
                summary: 'Technician performance report',
                description: 'Returns closed ticket count and average closing time (hours) per technician.',
            ),
        ),
    ],
    normalizationContext: ['groups' => ['performance:read']],
    paginationEnabled: false,
)]
final class TechnicianPerformance
{
    #[ApiProperty(identifier: true)]
    public int $technicianId;

    public string $name;

    public int $closedTickets;

    public float $averageClosingTimeHours;

    public function __construct(
        int $technicianId,
        string $name,
        int $closedTickets,
        float $averageClosingTimeHours,
    ) {
        $this->technicianId = $technicianId;
        $this->name = $name;
        $this->closedTickets = $closedTickets;
        $this->averageClosingTimeHours = $averageClosingTimeHours;
    }
}
