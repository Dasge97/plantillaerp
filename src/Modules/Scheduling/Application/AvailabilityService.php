<?php

namespace App\Modules\Scheduling\Application;

use App\Modules\Scheduling\Infrastructure\Persistence\Doctrine\AgendaBlockRepository;
use App\Modules\Staff\Domain\Entity\Employee;
use DateTimeImmutable;
use LogicException;

final class AvailabilityService
{
    public function __construct(private readonly AgendaBlockRepository $agendaBlockRepository)
    {
    }

    public function assertAvailable(Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): void
    {
        if (!$this->isAvailable($employee, $startDateTime, $endDateTime)) {
            throw new LogicException('El empleado no esta disponible en ese tramo.');
        }
    }

    public function isAvailable(Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): bool
    {
        if ($startDateTime >= $endDateTime) {
            return false;
        }

        if ($startDateTime->format('Y-m-d') !== $endDateTime->format('Y-m-d')) {
            return false;
        }

        $weekday = (int) $startDateTime->format('N');
        if (!$employee->worksOnWeekday($weekday)) {
            return false;
        }

        $startMinutes = ((int) $startDateTime->format('H') * 60) + (int) $startDateTime->format('i');
        $endMinutes = ((int) $endDateTime->format('H') * 60) + (int) $endDateTime->format('i');
        $workdayStartMinutes = ((int) $employee->getWorkdayStartTime()->format('H') * 60) + (int) $employee->getWorkdayStartTime()->format('i');
        $workdayEndMinutes = ((int) $employee->getWorkdayEndTime()->format('H') * 60) + (int) $employee->getWorkdayEndTime()->format('i');

        if ($startMinutes < $workdayStartMinutes || $endMinutes > $workdayEndMinutes) {
            return false;
        }

        return [] === $this->agendaBlockRepository->findOverlappingBusyOrBlocked($employee, $startDateTime, $endDateTime);
    }
}
