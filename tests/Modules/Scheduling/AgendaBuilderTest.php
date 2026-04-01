<?php

namespace App\Tests\Modules\Scheduling;

use App\Core\Company\Domain\Entity\Company;
use App\Core\User\Domain\Entity\User;
use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Scheduling\Application\AgendaBuilder;
use App\Modules\Scheduling\Infrastructure\Persistence\Doctrine\AgendaBlockRepository;
use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Staff\Domain\Entity\EmployeeTimeBlock;
use App\Modules\Staff\Domain\Enum\EmployeeTimeBlockType;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeTimeBlockRepository;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use App\Shared\Domain\ValueObject\Money;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AgendaBuilderTest extends TestCase
{
    public function testRebuildCreatesShiftManualBlockAndReservation(): void
    {
        $company = new Company('Acme', 'acme');
        $user = new User($company, 'pro@example.com', []);
        $employee = new Employee($company, $user, 'Pro Employee');

        $client = new Client($company, 'Cliente', '600000000');
        $service = new Service($company, 'Corte', new Money(2000), 60);
        $employee->assignService($service);

        $day = new DateTimeImmutable('2024-01-02 00:00:00');
        $reservation = new Reservation($company, $client, $service, $employee, $day->setTime(10, 0));
        $reservation->confirm();

        $manualBlock = new EmployeeTimeBlock(
            $company,
            $employee,
            EmployeeTimeBlockType::BLOCKED,
            'Bloqueo',
            $day->setTime(12, 0),
            $day->setTime(13, 0),
        );

        $agendaRepo = $this->createMock(AgendaBlockRepository::class);
        $employeeRepo = $this->createMock(EmployeeRepository::class);
        $timeBlockRepo = $this->createMock(EmployeeTimeBlockRepository::class);
        $reservationRepo = $this->createMock(ReservationRepository::class);

        $employeeRepo->method('findByCompany')->willReturn([$employee]);
        $timeBlockRepo->method('findForRange')->willReturn([$manualBlock]);
        $reservationRepo->method('findForCompanyRange')->willReturn([$reservation]);

        $agendaRepo->expects($this->once())->method('deleteForRange');
        $captured = [];
        $agendaRepo->expects($this->once())
            ->method('saveAll')
            ->willReturnCallback(static function (iterable $blocks) use (&$captured): void {
                $captured = is_array($blocks) ? $blocks : iterator_to_array($blocks);
            });

        $builder = new AgendaBuilder($agendaRepo, $employeeRepo, $timeBlockRepo, $reservationRepo);
        $builder->rebuildRange($company, $day->setTime(0, 0), $day->setTime(23, 59, 59));

        self::assertCount(3, $captured, 'Debe materializar turno, bloqueo manual y reserva');

        $types = array_map(static fn ($block) => $block->getType()->value, $captured);
        self::assertContains('shift', $types);
        self::assertContains('manual_block', $types);
        self::assertContains('reservation', $types);
    }
}
