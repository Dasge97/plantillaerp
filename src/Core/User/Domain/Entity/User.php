<?php

namespace App\Core\User\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Core\User\Domain\Enum\UserRole;
use App\Core\User\Infrastructure\Persistence\Doctrine\UserRepository;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'uniq_user_email', columns: ['email'])]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface, CompanyAwareInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne(fetch: 'EAGER')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\Column(length: 180)]
    private string $email;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column]
    private string $password;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: Employee::class, fetch: 'EAGER')]
    private ?Employee $employee = null;

    public function __construct(Company $company, string $email, array $roles = [UserRole::EMPLOYEE->value])
    {
        $this->id = new UuidV7();
        $this->company = $company;
        $this->email = mb_strtolower(trim($email));
        $this->roles = $this->normalizeRoles($roles);
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function changeEmail(string $email): void
    {
        $this->email = mb_strtolower(trim($email));
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = UserRole::EMPLOYEE->value;

        return array_values(array_unique($roles));
    }

    public function assignRoles(array $roles): void
    {
        $this->roles = $this->normalizeRoles($roles);
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    #[\Deprecated(reason: 'No temporary sensitive data is stored on the user entity.')]
    public function eraseCredentials(): void
    {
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

    public function getEmployee(): ?Employee
    {
        return $this->employee;
    }

    public function syncEmployee(?Employee $employee): void
    {
        $this->employee = $employee;
    }

    private function normalizeRoles(array $roles): array
    {
        return array_values(array_unique(array_map(static fn (mixed $role): string => (string) $role, $roles)));
    }

    public function __toString(): string
    {
        return $this->email;
    }
}
