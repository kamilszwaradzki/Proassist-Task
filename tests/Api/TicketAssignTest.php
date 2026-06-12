<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use App\Entity\Device;
use App\Entity\Technician;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\Priority;
use App\Enum\TicketStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class TicketAssignTest extends ApiTestCase
{
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testAdminCanAssignActiveTechnician(): void
    {
        [$ticket, $technician] = $this->createTicketWithTechnician();
        $token = $this->getJwtToken('admin@test.pl', ['ROLE_ADMIN']);

        $response = static::createClient()->request('POST', '/tickets/' . $ticket->getId() . '/assign', [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Content-Type'  => 'application/json',
            ],
            'json' => ['technicianId' => $technician->getId()],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonContains([
            'status'             => 'ASSIGNED',
            'assignedTechnician' => ['id' => $technician->getId()],
        ]);
    }

    public function testAssignInactiveTechnicianReturns422(): void
    {
        [$ticket, $technician] = $this->createTicketWithTechnician(active: false);
        $token = $this->getJwtToken('admin@test.pl', ['ROLE_ADMIN']);

        static::createClient()->request('POST', '/tickets/' . $ticket->getId() . '/assign', [
            'headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
            'json'    => ['technicianId' => $technician->getId()],
        ]);

        $this->assertResponseStatusCodeSame(422);
    }

    public function testNonAdminCannotAssignTechnician(): void
    {
        [$ticket, $technician] = $this->createTicketWithTechnician();
        $token = $this->getJwtToken('tech@test.pl', ['ROLE_TECHNICIAN']);

        static::createClient()->request('POST', '/tickets/' . $ticket->getId() . '/assign', [
            'headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
            'json'    => ['technicianId' => $technician->getId()],
        ]);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testInvalidStatusTransitionReturns422(): void
    {
        [$ticket, $technician] = $this->createTicketWithTechnician(status: TicketStatus::DONE);
        $token = $this->getJwtToken('admin@test.pl', ['ROLE_ADMIN']);

        static::createClient()->request('POST', '/tickets/' . $ticket->getId() . '/assign', [
            'headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
            'json'    => ['technicianId' => $technician->getId()],
        ]);

        $this->assertResponseStatusCodeSame(422);
    }

    /** @return array{Ticket, Technician} */
    private function createTicketWithTechnician(
        bool $active = true,
        TicketStatus $status = TicketStatus::NEW,
    ): array {
        $device = new Device();
        $device->setSerialNumber('TEST-' . uniqid())->setModel('Test Model')->setCustomerName('Test Customer');
        $this->em->persist($device);

        $technician = new Technician();
        $technician->setFirstName('Test')->setLastName('Tech')->setEmail('tech-' . uniqid() . '@test.pl')->setActive($active);
        $this->em->persist($technician);

        $ticket = new Ticket();
        $ticket->setTitle('Test Ticket')->setDescription('Test description longer text')->setPriority(Priority::MEDIUM)->setDevice($device);

        if ($status !== TicketStatus::NEW) {
            $ticket->setStatus($status);
            if ($status === TicketStatus::DONE) {
                $ticket->setClosedAt(new \DateTimeImmutable());
            }
        }

        $this->em->persist($ticket);
        $this->em->flush();

        return [$ticket, $technician];
    }

    private function getJwtToken(string $email, array $roles): string
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);

        if ($user === null) {
            $user = new User();
            $user->setEmail($email)->setRoles($roles)->setPassword($hasher->hashPassword(new User(), 'password'));
            $this->em->persist($user);
            $this->em->flush();
        }

        $jwtManager = static::getContainer()->get('lexik_jwt_authentication.jwt_manager');

        return $jwtManager->create($user);
    }
}
