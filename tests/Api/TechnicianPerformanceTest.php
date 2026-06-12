<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Entity\Device;
use App\Entity\Technician;
use App\Entity\Ticket;
use App\Entity\TicketHistory;
use App\Entity\User;
use App\Enum\Priority;
use App\Enum\TicketStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class TechnicianPerformanceTest extends ApiTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testAdminCanAccessReport(): void
    {
        $this->seedPerformanceData();
        $token = $this->getAdminToken();

        $response = static::createClient()->request('GET', '/reports/technicians-performance', [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept'        => 'application/json',
            ],
        ]);

        $this->assertResponseIsSuccessful();

        $data = $response->toArray();
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);

        $first = $data[0];
        $this->assertArrayHasKey('technicianId', $first);
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('closedTickets', $first);
        $this->assertArrayHasKey('averageClosingTimeHours', $first);
    }

    public function testNonAdminCannotAccessReport(): void
    {
        $token = $this->getTechnicianToken();

        static::createClient()->request('GET', '/reports/technicians-performance', [
            'headers' => ['Authorization' => 'Bearer ' . $token],
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    private function seedPerformanceData(): void
    {
        $technician = new Technician();
        $technician->setFirstName('Perf')->setLastName('Test')->setEmail('perf-' . uniqid() . '@test.pl')->setActive(true);
        $this->em->persist($technician);

        $device = new Device();
        $device->setSerialNumber('PERF-' . uniqid())->setModel('Model')->setCustomerName('Customer');
        $this->em->persist($device);

        $ticket = new Ticket();
        $ticket->setTitle('Closed ticket')
               ->setDescription('Long description for the test ticket')
               ->setPriority(Priority::HIGH)
               ->setDevice($device)
               ->setStatus(TicketStatus::DONE)
               ->setAssignedTechnician($technician)
               ->setClosedAt(new \DateTimeImmutable());

        $history = new TicketHistory();
        $history->setOldStatus(TicketStatus::IN_PROGRESS)->setNewStatus(TicketStatus::DONE)->setChangedBy('admin@test.pl');
        $ticket->addHistory($history);

        $this->em->persist($ticket);
        $this->em->flush();
    }

    private function getAdminToken(): string
    {
        return $this->createUserToken('admin-report@test.pl', ['ROLE_ADMIN']);
    }

    private function getTechnicianToken(): string
    {
        return $this->createUserToken('tech-report@test.pl', ['ROLE_TECHNICIAN']);
    }

    private function createUserToken(string $email, array $roles): string
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);

        if ($user === null) {
            $user = new User();
            $user->setEmail($email)->setRoles($roles)->setPassword($hasher->hashPassword(new User(), 'password'));
            $this->em->persist($user);
            $this->em->flush();
        }

        return static::getContainer()->get('lexik_jwt_authentication.jwt_manager')->create($user);
    }
}
