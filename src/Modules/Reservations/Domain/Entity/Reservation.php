<?php

namespace App\Modules\Reservations\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use App\Modules\Reservations\Domain\ValueObject\ReservationCode;
use App\Modules\Reservations\Infrastructure\Persistence\Doctrine\ReservationRepository;
use App\Modules\Services\Domain\Entity\Service;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use DateInterval;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use LogicException;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservations')]
#[ORM\UniqueConstraint(name: 'uniq_reservation_code', columns: ['code'])]
#[ORM\HasLifecycleCallbacks]
class Reservation implements CompanyAwareInterface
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
    private Client $client;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Service $service;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Employee $employee;

    #[ORM\Column]
    private DateTimeImmutable $startDateTime;

    #[ORM\Column]
    private DateTimeImmutable $endDateTime;

    #[ORM\Column(enumType: ReservationStatus::class)]
    private ReservationStatus $status;

    #[ORM\Column(length: 32)]
    private string $code;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $internalNotes = null;

    public function __construct(
        Company $company,
        Client $client,
        Service $service,
        Employee $employee,
        DateTimeImmutable $startDateTime,
        ?ReservationCode $code = null,
    ) {
        $this->id = new UuidV7();
        $this->company = $company;
        $this->assertSameCompany($client->getCompany(), $service->getCompany(), $employee->getCompany());

        if (!$employee->canPerform($service)) {
            throw new LogicException('The selected employee cannot perform the selected service.');
        }

        $this->client = $client;
        $this->service = $service;
        $this->employee = $employee;
        $this->startDateTime = $startDateTime;
        $this->endDateTime = $startDateTime->add(new DateInterval(sprintf('PT%dM', $service->getDurationMinutes())));

        if (!$employee->isAvailableForPeriod($this->startDateTime, $this->endDateTime)) {
            throw new LogicException('The selected employee is outside configured working hours.');
        }

        $this->status = ReservationStatus::PENDING;
        $this->code = (string) ($code ?? ReservationCode::generate());
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function getService(): Service
    {
        return $this->service;
    }

    public function getEmployee(): Employee
    {
        return $this->employee;
    }

    public function getStartDateTime(): DateTimeImmutable
    {
        return $this->startDateTime;
    }

    public function getEndDateTime(): DateTimeImmutable
    {
        return $this->endDateTime;
    }

    public function getStatus(): ReservationStatus
    {
        return $this->status;
    }

    public function getCode(): ReservationCode
    {
        return new ReservationCode($this->code);
    }

    public function getInternalNotes(): ?string
    {
        return $this->internalNotes;
    }

    public function changeInternalNotes(?string $internalNotes): void
    {
        $this->internalNotes = null === $internalNotes || '' === trim($internalNotes) ? null : trim($internalNotes);
    }

    public function confirm(): void
    {
        $this->status = ReservationStatus::CONFIRMED;
    }

    public function markPending(): void
    {
        $this->status = ReservationStatus::PENDING;
    }

    public function cancel(): void
    {
        $this->status = ReservationStatus::CANCELLED;
    }

    public function reschedule(Client $client, Service $service, Employee $employee, DateTimeImmutable $startDateTime): void
    {
        $this->assertSameCompany($client->getCompany(), $service->getCompany(), $employee->getCompany());

        if (!$employee->canPerform($service)) {
            throw new LogicException('The selected employee cannot perform the selected service.');
        }

        $this->client = $client;
        $this->service = $service;
        $this->employee = $employee;
        $this->startDateTime = $startDateTime;
        $this->endDateTime = $startDateTime->add(new DateInterval(sprintf('PT%dM', $service->getDurationMinutes())));

        if (!$employee->isAvailableForPeriod($this->startDateTime, $this->endDateTime)) {
            throw new LogicException('The selected employee is outside configured working hours.');
        }
    }

    public function overlaps(DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): bool
    {
        return $this->startDateTime < $endDateTime && $this->endDateTime > $startDateTime;
    }

    public function __toString(): string
    {
        return $this->code;
    }

    private function assertSameCompany(Company ...$companies): void
    {
        foreach ($companies as $candidate) {
            if ((string) $candidate->getId() !== (string) $this->company->getId()) {
                throw new LogicException('All reservation actors must belong to the same company.');
            }
        }
    }
}
