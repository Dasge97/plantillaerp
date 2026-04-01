<?php

namespace App\Modules\Staff\Infrastructure\Form;

use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Staff\Domain\Entity\EmployeeTimeBlock;
use App\Modules\Staff\Domain\Enum\EmployeeTimeBlockType;
use DateTimeImmutable;

final class EmployeeTimeBlockFormData
{
    public ?Employee $employee = null;

    public EmployeeTimeBlockType $type = EmployeeTimeBlockType::BLOCKED;

    public string $label = '';

    public ?string $notes = null;

    public ?DateTimeImmutable $startDateTime;

    public ?DateTimeImmutable $endDateTime;

    public function __construct()
    {
        $this->startDateTime = new DateTimeImmutable('tomorrow 13:00');
        $this->endDateTime = new DateTimeImmutable('tomorrow 14:00');
    }

    public static function fromEntity(EmployeeTimeBlock $timeBlock): self
    {
        $data = new self();
        $data->employee = $timeBlock->getEmployee();
        $data->type = $timeBlock->getType();
        $data->label = $timeBlock->getLabel();
        $data->notes = $timeBlock->getNotes();
        $data->startDateTime = $timeBlock->getStartDateTime();
        $data->endDateTime = $timeBlock->getEndDateTime();

        return $data;
    }
}
