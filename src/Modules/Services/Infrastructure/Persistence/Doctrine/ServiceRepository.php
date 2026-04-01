<?php

namespace App\Modules\Services\Infrastructure\Persistence\Doctrine;

use App\Core\Company\Domain\Entity\Company;
use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Modules\Services\Domain\Entity\Service;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Service>
 */
final class ServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Service::class);
    }

    /** @return list<Service> */
    public function findVisibleForUser(User $user): array
    {
        $qb = $this->createQueryBuilder('service')
            ->leftJoin('service.employees', 'employee')->addSelect('employee')
            ->andWhere('service.company = :company')
            ->setParameter('company', $user->getCompany())
            ->orderBy('service.name', 'ASC');

        if (!in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $qb
                ->andWhere('employee.user = :user')
                ->setParameter('user', $user);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<Service> */
    public function findByCompany(Company $company): array
    {
        return $this->createQueryBuilder('service')
            ->leftJoin('service.employees', 'employee')->addSelect('employee')
            ->andWhere('service.company = :company')
            ->setParameter('company', $company)
            ->orderBy('service.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countVisibleForUser(User $user): int
    {
        $qb = $this->createQueryBuilder('service')
            ->select('COUNT(DISTINCT service.id)')
            ->leftJoin('service.employees', 'employee')
            ->andWhere('service.company = :company')
            ->setParameter('company', $user->getCompany());

        if (!in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $qb
                ->andWhere('employee.user = :user')
                ->setParameter('user', $user);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}
