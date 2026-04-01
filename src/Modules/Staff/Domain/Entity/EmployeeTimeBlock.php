<?php

namespace App\Modules\Staff\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Staff\Domain\Enum\EmployeeTimeBlockType;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeTimeBlockRepository;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: EmployeeTimeBlockRepository::class)]
#[ORM\Table(name: 'employee_time_blocks')]
#[ORM\HasLifecycleCallbacks]
class EmployeeTimeBlock implements CompanyAwareInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\ManyToOne(inversedBy: 'timeBlocks')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Employee $employee;

    #[ORM\Column(enumType: EmployeeTimeBlockType::class)]
    private EmployeeTimeBlockType $type;

    #[ORM\Column(length: 120)]
    private string $label;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes;

    #[ORM\Column]
    private DateTimeImmutable $startDateTime;

    #[ORM\Column]
    private DateTimeImmutable $endDateTime;

    public function __construct(
        Company $company,
        Employee $employee,
        EmployeeTimeBlockType $type,
        string $label,
        DateTimeImmutable $startDateTime,
        DateTimeImmutable $endDateTime,
        ?string $notes = null,
    ) {
        if ((string) $company->getId() !== (string) $employee->getCompany()->getId()) {
            throw new InvalidArgumentException('Employee time block must belong to the same company as the employee.');
        }

        if ($startDateTime >= $endDateTime) {
            throw new InvalidArgumentException('Time block start must be earlier than end.');
        }

        $this->id = new UuidV7();
        $this->company = $company;
        $this->employee = $employee;
        $this->type = $type;
        $this->label = trim($label);
        $this->startDateTime = $startDateTime;
        $this->endDateTime = $endDateTime;
        $this->notes = $notes;
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getEmployee(): Employee
    {
        return $this->employee;
    }

    public function getType(): EmployeeTimeBlockType
    {
        return $this->type;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getStartDateTime(): DateTimeImmutable
    {
        return $this->startDateTime;
    }

    public function getEndDateTime(): DateTimeImmutable
    {
        return $this->endDateTime;
    }

    public function overlaps(DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): bool
    {
        return $this->startDateTime < $endDateTime && $this->endDateTime > $startDateTime;
    }

    public function update(Employee $employee, EmployeeTimeBlockType $type, string $label, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?string $notes): void
    {
        if ($startDateTime >= $endDateTime) {
            throw new InvalidArgumentException('Time block start must be earlier than end.');
        }

        $this->employee = $employee;
        $this->type = $type;
        $this->label = trim($label);
        $this->startDateTime = $startDateTime;
        $this->endDateTime = $endDateTime;
        $this->notes = $notes;
    }
}
