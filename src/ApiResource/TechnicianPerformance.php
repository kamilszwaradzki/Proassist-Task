<?php

declare(strict_types=1);

namespace App\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use App\State\Provider\TechnicianPerformanceProvider;

#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/reports/technicians-performance',
            provider: TechnicianPerformanceProvider::class,
            security: "is_granted('ROLE_ADMIN')",
            openapiContext: [
                'summary'     => 'Technician performance report',
                'description' => 'Returns performance statistics for all technicians: closed tickets count and average closing time.',
                'responses'   => [
                    '200' => [
                        'description' => 'Performance report',
                        'content'     => [
                            'application/json' => [
                                'example' => [
                                    [
                                        'technicianId'           => 1,
                                        'name'                   => 'John Doe',
                                        'closedTickets'          => 15,
                                        'averageClosingTimeHours' => 5.2,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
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
