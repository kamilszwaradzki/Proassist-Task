<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Device;
use App\Entity\Technician;
use App\Entity\Ticket;
use App\Entity\TicketHistory;
use App\Entity\User;
use App\Enum\Priority;
use App\Enum\TicketStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
    ) {}

    public function load(ObjectManager $manager): void
    {
        // Technicians
        $tech1 = $this->makeTechnician('Jan', 'Kowalski', 'jan.kowalski@example.com');
        $tech2 = $this->makeTechnician('Anna', 'Nowak', 'anna.nowak@example.com');
        $tech3 = $this->makeTechnician('Piotr', 'Wiśniewski', 'piotr.wisniewski@example.com', active: false);

        foreach ([$tech1, $tech2, $tech3] as $t) {
            $manager->persist($t);
        }

        // Users
        $admin = new User();
        $admin->setEmail('admin@proassist.pl')
              ->setRoles(['ROLE_ADMIN'])
              ->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $userTech1 = new User();
        $userTech1->setEmail('jan@proassist.pl')
                  ->setRoles(['ROLE_TECHNICIAN'])
                  ->setPassword($this->hasher->hashPassword($userTech1, 'tech123'))
                  ->setTechnician($tech1);
        $manager->persist($userTech1);

        $userTech2 = new User();
        $userTech2->setEmail('anna@proassist.pl')
                  ->setRoles(['ROLE_TECHNICIAN'])
                  ->setPassword($this->hasher->hashPassword($userTech2, 'tech123'))
                  ->setTechnician($tech2);
        $manager->persist($userTech2);

        // Devices
        $devices = [];
        $deviceData = [
            ['SN-001', 'Printer HP LaserJet',    'Firma ABC Sp. z o.o.'],
            ['SN-002', 'Laptop Dell XPS 15',      'Jan Nowak'],
            ['SN-003', 'Monitor LG UltraWide',   'Firma XYZ S.A.'],
            ['SN-004', 'Server Dell PowerEdge',   'Data Center Ltd.'],
            ['SN-005', 'Tablet Apple iPad Pro',   'Freelancer Studio'],
        ];

        foreach ($deviceData as [$sn, $model, $customer]) {
            $device = new Device();
            $device->setSerialNumber($sn)->setModel($model)->setCustomerName($customer);
            $manager->persist($device);
            $devices[] = $device;
        }

        $manager->flush();

        // Tickets
        $ticketData = [
            ['Printer not printing',   'HP LaserJet prints blank pages.', Priority::HIGH,     TicketStatus::NEW,         $devices[0], null],
            ['Laptop overheating',     'CPU hits 95C under light load.',  Priority::CRITICAL, TicketStatus::ASSIGNED,    $devices[1], $tech1],
            ['Monitor flickering',     'Screen flickers at 144Hz.',        Priority::MEDIUM,   TicketStatus::IN_PROGRESS, $devices[2], $tech2],
            ['Server RAID degraded',   'One disk failed in RAID 5.',       Priority::CRITICAL, TicketStatus::DONE,        $devices[3], $tech1],
            ['Tablet screen cracked',  'Screen cracked, touch still works.', Priority::LOW,   TicketStatus::CANCELLED,   $devices[4], null],
            ['Printer paper jam',      'Paper jams every 10 pages.',       Priority::MEDIUM,   TicketStatus::NEW,         $devices[0], null],
            ['Laptop battery dead',    'Battery lasts 10 min.',            Priority::HIGH,     TicketStatus::ASSIGNED,    $devices[1], $tech2],
        ];

        foreach ($ticketData as [$title, $desc, $priority, $status, $device, $tech]) {
            $ticket = new Ticket();
            $ticket->setTitle($title)
                   ->setDescription($desc)
                   ->setPriority($priority)
                   ->setDevice($device);

            if ($tech !== null) {
                $ticket->setAssignedTechnician($tech);
            }

            // Simulate status transitions with history
            $history = new TicketHistory();
            $history->setOldStatus(null)
                    ->setNewStatus(TicketStatus::NEW)
                    ->setChangedBy('system');
            $ticket->addHistory($history);

            if ($status !== TicketStatus::NEW) {
                $ticket->setStatus($status);

                $h2 = new TicketHistory();
                $h2->setOldStatus(TicketStatus::NEW)
                   ->setNewStatus($status)
                   ->setChangedBy('admin@proassist.pl');
                $ticket->addHistory($h2);
            }

            if ($status === TicketStatus::DONE) {
                $ticket->setClosedAt(new \DateTimeImmutable('-2 hours'));
            }

            $manager->persist($ticket);
        }

        $manager->flush();
    }

    private function makeTechnician(
        string $firstName,
        string $lastName,
        string $email,
        bool $active = true,
    ): Technician {
        $t = new Technician();
        $t->setFirstName($firstName)
          ->setLastName($lastName)
          ->setEmail($email)
          ->setActive($active);

        return $t;
    }
}
