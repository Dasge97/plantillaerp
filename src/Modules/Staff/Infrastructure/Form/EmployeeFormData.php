<?php

namespace App\Modules\Staff\Infrastructure\Form;

use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Staff\Domain\Entity\Employee;
use DateTimeImmutable;

final class EmployeeFormData
{
    public string $name = '';

    public string $email = '';

    public ?string $plainPassword = null;

    public bool $isActive = true;

    public bool $worksOnMonday = true;

    public bool $worksOnTuesday = true;

    public bool $worksOnWednesday = true;

    public bool $worksOnThursday = true;

    public bool $worksOnFriday = true;

    public bool $worksOnSaturday = false;

    public bool $worksOnSunday = false;

    public ?DateTimeImmutable $workdayStartTime;

    public ?DateTimeImmutable $workdayEndTime;

    /** @var list<Service> */
    public array $services = [];

    public function __construct()
    {
        $this->workdayStartTime = new DateTimeImmutable('09:00');
        $this->workdayEndTime = new DateTimeImmutable('18:00');
    }

    public static function fromEntity(Employee $employee): self
    {
        $data = new self();
        $data->name = $employee->getName();
        $data->email = $employee->getUser()->getEmail();
        $data->isActive = $employee->isActive();
        $data->services = $employee->getServices()->toArray();
        $data->worksOnMonday = $employee->worksOnWeekday(1);
        $data->worksOnTuesday = $employee->worksOnWeekday(2);
        $data->worksOnWednesday = $employee->worksOnWeekday(3);
        $data->worksOnThursday = $employee->worksOnWeekday(4);
        $data->worksOnFriday = $employee->worksOnWeekday(5);
        $data->worksOnSaturday = $employee->worksOnWeekday(6);
        $data->worksOnSunday = $employee->worksOnWeekday(7);
        $data->workdayStartTime = $employee->getWorkdayStartTime();
        $data->workdayEndTime = $employee->getWorkdayEndTime();

        return $data;
    }
}
