<?php

namespace App\Modules\Staff\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Core\User\Domain\Entity\User;
use App\Modules\Staff\Infrastructure\Persistence\Doctrine\EmployeeRepository;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Services\Domain\Entity\Service;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: EmployeeRepository::class)]
#[ORM\Table(name: 'employees')]
#[ORM\HasLifecycleCallbacks]
class Employee implements CompanyAwareInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\OneToOne(inversedBy: 'employee')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(type: 'time_immutable')]
    private DateTimeImmutable $workdayStartTime;

    #[ORM\Column(type: 'time_immutable')]
    private DateTimeImmutable $workdayEndTime;

    #[ORM\Column(options: ['default' => true])]
    private bool $worksOnMonday = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $worksOnTuesday = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $worksOnWednesday = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $worksOnThursday = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $worksOnFriday = true;

    #[ORM\Column(options: ['default' => false])]
    private bool $worksOnSaturday = false;

    #[ORM\Column(options: ['default' => false])]
    private bool $worksOnSunday = false;

    /** @var Collection<int, Service> */
    #[ORM\ManyToMany(targetEntity: Service::class, inversedBy: 'employees')]
    #[ORM\JoinTable(name: 'employees_services')]
    private Collection $services;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'employee', targetEntity: Reservation::class)]
    private Collection $reservations;

    /** @var Collection<int, EmployeeTimeBlock> */
    #[ORM\OneToMany(mappedBy: 'employee', targetEntity: EmployeeTimeBlock::class)]
    private Collection $timeBlocks;

    public function __construct(Company $company, User $user, string $name)
    {
        $this->id = new UuidV7();
        $this->company = $company;
        $this->user = $user;
        $this->name = trim($name);
        $this->services = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->timeBlocks = new ArrayCollection();
        $this->workdayStartTime = new DateTimeImmutable('09:00');
        $this->workdayEndTime = new DateTimeImmutable('18:00');
        $this->user->syncEmployee($this);
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $this->name = trim($name);
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
    }

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function getWorkdayStartTime(): DateTimeImmutable
    {
        return $this->workdayStartTime;
    }

    public function getWorkdayEndTime(): DateTimeImmutable
    {
        return $this->workdayEndTime;
    }

    public function updateWorkingHours(DateTimeImmutable $startTime, DateTimeImmutable $endTime): void
    {
        if ($this->toMinutes($startTime) >= $this->toMinutes($endTime)) {
            throw new \InvalidArgumentException('Working day start time must be earlier than end time.');
        }

        $this->workdayStartTime = $startTime;
        $this->workdayEndTime = $endTime;
    }

    /** @return array<int, bool> */
    public function getWorkingDays(): array
    {
        return [
            1 => $this->worksOnMonday,
            2 => $this->worksOnTuesday,
            3 => $this->worksOnWednesday,
            4 => $this->worksOnThursday,
            5 => $this->worksOnFriday,
            6 => $this->worksOnSaturday,
            7 => $this->worksOnSunday,
        ];
    }

    /** @param array<int, bool> $days */
    public function synchronizeWorkingDays(array $days): void
    {
        $this->worksOnMonday = (bool) ($days[1] ?? false);
        $this->worksOnTuesday = (bool) ($days[2] ?? false);
        $this->worksOnWednesday = (bool) ($days[3] ?? false);
        $this->worksOnThursday = (bool) ($days[4] ?? false);
        $this->worksOnFriday = (bool) ($days[5] ?? false);
        $this->worksOnSaturday = (bool) ($days[6] ?? false);
        $this->worksOnSunday = (bool) ($days[7] ?? false);
    }

    public function worksOnWeekday(int $weekday): bool
    {
        return (bool) ($this->getWorkingDays()[$weekday] ?? false);
    }

    public function isAvailableForPeriod(DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): bool
    {
        if (!$this->isActive) {
            return false;
        }

        if ($startDateTime->format('Y-m-d') !== $endDateTime->format('Y-m-d')) {
            return false;
        }

        $weekday = (int) $startDateTime->format('N');
        if (!$this->worksOnWeekday($weekday)) {
            return false;
        }

        $startMinutes = $this->toMinutes($startDateTime);
        $endMinutes = $this->toMinutes($endDateTime);

        return $startMinutes >= $this->toMinutes($this->workdayStartTime)
            && $endMinutes <= $this->toMinutes($this->workdayEndTime);
    }

    /** @return Collection<int, EmployeeTimeBlock> */
    public function getTimeBlocks(): Collection
    {
        return $this->timeBlocks;
    }

    /** @return Collection<int, Service> */
    public function getServices(): Collection
    {
        return $this->services;
    }

    public function canPerform(Service $service): bool
    {
        return $this->services->contains($service);
    }

    public function assignService(Service $service): void
    {
        if ($this->services->contains($service)) {
            return;
        }

        $this->services->add($service);
        $service->assignEmployee($this);
    }

    public function revokeService(Service $service): void
    {
        if (!$this->services->contains($service)) {
            return;
        }

        $this->services->removeElement($service);
        $service->revokeEmployee($this);
    }

    public function synchronizeServices(iterable $services): void
    {
        foreach ($this->services->toArray() as $service) {
            if (!in_array($service, is_array($services) ? $services : iterator_to_array($services), true)) {
                $this->revokeService($service);
            }
        }

        foreach ($services as $service) {
            $this->assignService($service);
        }
    }

    public function __toString(): string
    {
        return $this->name;
    }

    private function toMinutes(DateTimeImmutable $dateTime): int
    {
        return ((int) $dateTime->format('H') * 60) + (int) $dateTime->format('i');
    }
}
