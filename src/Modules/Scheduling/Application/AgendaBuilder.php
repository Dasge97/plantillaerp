<?php

namespace App\Modules\Scheduling\Application;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use App\Modules\Scheduling\Domain\Entity\AgendaBlock;
use App\Modules\Scheduling\Infrastructure\Persistence\Doctrine\AgendaBlockRepository;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeTimeBlockRepository;
use DateInterval;
use DateTimeImmutable;

final class AgendaBuilder
{
    public function __construct(
        private readonly AgendaBlockRepository $agendaBlockRepository,
        private readonly EmployeeRepository $employeeRepository,
        private readonly EmployeeTimeBlockRepository $timeBlockRepository,
        private readonly ReservationRepository $reservationRepository,
    ) {
    }

    /** @param list<string> $employeeIds */
    public function rebuildRange(Company $company, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, array $employeeIds = []): void
    {
        $employees = array_filter(
            $this->employeeRepository->findByCompany($company),
            static fn ($employee): bool => $employeeIds === [] || in_array((string) $employee->getId(), $employeeIds, true),
        );

        $timeBlocks = $this->timeBlockRepository->findForRange($company, $startDateTime, $endDateTime);
        $timeBlocksByEmployee = [];
        foreach ($timeBlocks as $timeBlock) {
            $timeBlocksByEmployee[(string) $timeBlock->getEmployee()->getId()][] = $timeBlock;
        }

        $reservations = array_filter(
            $this->reservationRepository->findForCompanyRange($company, $startDateTime, $endDateTime),
            static fn ($reservation) => $reservation->getStatus() !== ReservationStatus::CANCELLED,
        );
        $reservationsByEmployee = [];
        foreach ($reservations as $reservation) {
            $reservationsByEmployee[(string) $reservation->getEmployee()->getId()][] = $reservation;
        }

        $this->agendaBlockRepository->deleteForRange($company, $startDateTime, $endDateTime, $employeeIds);

        $blocks = [];

        foreach ($employees as $employee) {
            if (!$employee->isActive()) {
                continue;
            }

            $currentDate = new DateTimeImmutable($startDateTime->format('Y-m-d') . ' 00:00:00');
            $rangeEnd = new DateTimeImmutable($endDateTime->format('Y-m-d') . ' 23:59:59');

            while ($currentDate <= $rangeEnd) {
                $weekday = (int) $currentDate->format('N');
                if ($this->isWeekendClosed($currentDate) || !$employee->worksOnWeekday($weekday)) {
                    $currentDate = $currentDate->add(new DateInterval('P1D'));
                    continue;
                }

                $dayStart = $currentDate->setTime((int) $employee->getWorkdayStartTime()->format('H'), (int) $employee->getWorkdayStartTime()->format('i'));
                $dayEnd = $currentDate->setTime((int) $employee->getWorkdayEndTime()->format('H'), (int) $employee->getWorkdayEndTime()->format('i'));

                if ($dayStart < $endDateTime && $dayEnd > $startDateTime) {
                    $blocks[] = AgendaBlock::shift($company, $employee, $dayStart, $dayEnd);
                }

                $currentDate = $currentDate->add(new DateInterval('P1D'));
            }

            foreach ($timeBlocksByEmployee[(string) $employee->getId()] ?? [] as $timeBlock) {
                $blocks[] = AgendaBlock::manualBlock(
                    $company,
                    $employee,
                    $timeBlock->getStartDateTime(),
                    $timeBlock->getEndDateTime(),
                    $timeBlock->getId(),
                );
            }

            foreach ($reservationsByEmployee[(string) $employee->getId()] ?? [] as $reservation) {
                $blocks[] = AgendaBlock::reservation(
                    $company,
                    $employee,
                    $reservation->getStartDateTime(),
                    $reservation->getEndDateTime(),
                    $reservation->getId(),
                );
            }
        }

        if ($blocks !== []) {
            $this->agendaBlockRepository->saveAll($blocks);
        }
    }

    private function isWeekendClosed(DateTimeImmutable $date): bool
    {
        return in_array((int) $date->format('N'), [6, 7], true);
    }
}
