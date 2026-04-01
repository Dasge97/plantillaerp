<?php

namespace App\Modules\Services\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Services\Infrastructure\Persistence\Doctrine\ServiceRepository;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use App\Shared\Domain\ValueObject\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: ServiceRepository::class)]
#[ORM\Table(name: 'services')]
#[ORM\HasLifecycleCallbacks]
class Service implements CompanyAwareInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Embedded(class: Money::class, columnPrefix: 'price_')]
    private Money $price;

    #[ORM\Column]
    private int $durationMinutes;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    /** @var Collection<int, Employee> */
    #[ORM\ManyToMany(mappedBy: 'services', targetEntity: Employee::class)]
    private Collection $employees;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'service', targetEntity: Reservation::class)]
    private Collection $reservations;

    public function __construct(Company $company, string $name, Money $price, int $durationMinutes)
    {
        $this->id = new UuidV7();
        $this->company = $company;
        $this->name = trim($name);
        $this->price = $price;
        $this->durationMinutes = $durationMinutes;
        $this->employees = new ArrayCollection();
        $this->reservations = new ArrayCollection();
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        $this->name = trim($name);
    }

    public function getPrice(): Money
    {
        return $this->price;
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function redefine(Money $price, int $durationMinutes): void
    {
        $this->price = $price;
        $this->durationMinutes = $durationMinutes;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
    }

    public function assignEmployee(Employee $employee): void
    {
        if ($this->employees->contains($employee)) {
            return;
        }

        $this->employees->add($employee);
    }

    public function revokeEmployee(Employee $employee): void
    {
        $this->employees->removeElement($employee);
    }

    /** @return Collection<int, Employee> */
    public function getEmployees(): Collection
    {
        return $this->employees;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
