<?php

namespace App\Modules\Scheduling\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Scheduling\Domain\Enum\AgendaBlockStatus;
use App\Modules\Scheduling\Domain\Enum\AgendaBlockType;
use App\Modules\Scheduling\Infrastructure\Persistence\Doctrine\AgendaBlockRepository;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: AgendaBlockRepository::class)]
#[ORM\Table(name: 'agenda_blocks')]
#[ORM\HasLifecycleCallbacks]
class AgendaBlock implements CompanyAwareInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Employee $employee;

    #[ORM\Column(enumType: AgendaBlockType::class)]
    private AgendaBlockType $type;

    #[ORM\Column(enumType: AgendaBlockStatus::class)]
    private AgendaBlockStatus $status;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?UuidV7 $sourceId;

    #[ORM\Column]
    private DateTimeImmutable $startDateTime;

    #[ORM\Column]
    private DateTimeImmutable $endDateTime;

    public function __construct(
        Company $company,
        Employee $employee,
        AgendaBlockType $type,
        AgendaBlockStatus $status,
        DateTimeImmutable $startDateTime,
        DateTimeImmutable $endDateTime,
        ?UuidV7 $sourceId = null,
    ) {
        if ($startDateTime >= $endDateTime) {
            throw new InvalidArgumentException('Agenda block start must be earlier than end.');
        }

        $this->id = new UuidV7();
        $this->company = $company;
        $this->employee = $employee;
        $this->type = $type;
        $this->status = $status;
        $this->startDateTime = $startDateTime;
        $this->endDateTime = $endDateTime;
        $this->sourceId = $sourceId;
    }

    public static function shift(Company $company, Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): self
    {
        return new self($company, $employee, AgendaBlockType::SHIFT, AgendaBlockStatus::OPEN, $startDateTime, $endDateTime);
    }

    public static function manualBlock(Company $company, Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?UuidV7 $sourceId): self
    {
        return new self($company, $employee, AgendaBlockType::MANUAL_BLOCK, AgendaBlockStatus::BLOCKED, $startDateTime, $endDateTime, $sourceId);
    }

    public static function reservation(Company $company, Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, UuidV7 $sourceId): self
    {
        return new self($company, $employee, AgendaBlockType::RESERVATION, AgendaBlockStatus::BUSY, $startDateTime, $endDateTime, $sourceId);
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

    public function getType(): AgendaBlockType
    {
        return $this->type;
    }

    public function getStatus(): AgendaBlockStatus
    {
        return $this->status;
    }

    public function getSourceId(): ?UuidV7
    {
        return $this->sourceId;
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
}
