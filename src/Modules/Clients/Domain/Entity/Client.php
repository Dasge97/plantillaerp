<?php

namespace App\Modules\Clients\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Clients\Infrastructure\Persistence\Doctrine\ClientRepository;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: ClientRepository::class)]
#[ORM\Table(name: 'clients')]
#[ORM\HasLifecycleCallbacks]
class Client implements CompanyAwareInterface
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

    #[ORM\Column(length: 40)]
    private string $phone;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes;

    /** @var Collection<int, Reservation> */
    #[ORM\OneToMany(mappedBy: 'client', targetEntity: Reservation::class)]
    private Collection $reservations;

    public function __construct(Company $company, string $name, string $phone, ?string $notes = null)
    {
        $this->id = new UuidV7();
        $this->company = $company;
        $this->name = trim($name);
        $this->phone = trim($phone);
        $this->notes = $notes;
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

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function changePhone(string $phone): void
    {
        $this->phone = trim($phone);
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function changeNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
