<?php

namespace App\Modules\Staff\Infrastructure\Persistence\Doctrine;

use App\Core\Company\Domain\Entity\Company;
use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Staff\Domain\Entity\Employee;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Employee>
 */
class EmployeeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Employee::class);
    }

    /** @return list<Employee> */
    public function findByCompany(Company $company): array
    {
        return $this->createQueryBuilder('employee')
            ->leftJoin('employee.user', 'user')->addSelect('user')
            ->leftJoin('employee.services', 'service')->addSelect('service')
            ->andWhere('employee.company = :company')
            ->setParameter('company', $company)
            ->orderBy('employee.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findOneByUser(User $user): ?Employee
    {
        return $this->findOneBy(['user' => $user]);
    }

    public function countByCompany(Company $company): int
    {
        return (int) $this->createQueryBuilder('employee')
            ->select('COUNT(employee.id)')
            ->andWhere('employee.company = :company')
            ->setParameter('company', $company)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return list<Employee> */
    public function findVisibleForUser(User $user): array
    {
        if (!in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $employee = $this->findOneByUser($user);

            return $employee instanceof Employee ? [$employee] : [];
        }

        return $this->findByCompany($user->getCompany());
    }
}
