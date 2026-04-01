<?php

namespace App\Modules\Staff\Infrastructure\Persistence\Doctrine;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Staff\Domain\Entity\Employee;
use App\Modules\Staff\Domain\Entity\EmployeeTimeBlock;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmployeeTimeBlock>
 */
class EmployeeTimeBlockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmployeeTimeBlock::class);
    }

    /** @return list<EmployeeTimeBlock> */
    public function findByCompany(Company $company, ?string $employeeId = null): array
    {
        $qb = $this->createQueryBuilder('timeBlock')
            ->leftJoin('timeBlock.employee', 'employee')->addSelect('employee')
            ->andWhere('timeBlock.company = :company')
            ->setParameter('company', $company)
            ->orderBy('timeBlock.startDateTime', 'ASC');

        if (null !== $employeeId && '' !== $employeeId) {
            $qb->andWhere('employee.id = :employeeId')->setParameter('employeeId', $employeeId);
        }

        return $qb->getQuery()->getResult();
    }

    public function hasOverlap(Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?EmployeeTimeBlock $excluded = null): bool
    {
        $qb = $this->createQueryBuilder('timeBlock')
            ->select('COUNT(timeBlock.id)')
            ->andWhere('timeBlock.employee = :employee')
            ->andWhere('timeBlock.startDateTime < :endDateTime')
            ->andWhere('timeBlock.endDateTime > :startDateTime')
            ->setParameter('employee', $employee)
            ->setParameter('startDateTime', $startDateTime)
            ->setParameter('endDateTime', $endDateTime);

        if (null !== $excluded) {
            $qb->andWhere('timeBlock != :excluded')->setParameter('excluded', $excluded);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /** @return list<EmployeeTimeBlock> */
    public function findForDay(Company $company, DateTimeImmutable $date, ?string $employeeId = null): array
    {
        $startOfDay = new DateTimeImmutable($date->format('Y-m-d') . ' 00:00:00');
        $endOfDay = new DateTimeImmutable($date->format('Y-m-d') . ' 23:59:59');

        $qb = $this->createQueryBuilder('timeBlock')
            ->leftJoin('timeBlock.employee', 'employee')->addSelect('employee')
            ->andWhere('timeBlock.company = :company')
            ->andWhere('timeBlock.startDateTime < :endOfDay')
            ->andWhere('timeBlock.endDateTime > :startOfDay')
            ->setParameter('company', $company)
            ->setParameter('startOfDay', $startOfDay)
            ->setParameter('endOfDay', $endOfDay)
            ->orderBy('timeBlock.startDateTime', 'ASC');

        if (null !== $employeeId && '' !== $employeeId) {
            $qb->andWhere('employee.id = :employeeId')->setParameter('employeeId', $employeeId);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<EmployeeTimeBlock> */
    public function findForRange(Company $company, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?string $employeeId = null): array
    {
        $qb = $this->createQueryBuilder('timeBlock')
            ->leftJoin('timeBlock.employee', 'employee')->addSelect('employee')
            ->andWhere('timeBlock.company = :company')
            ->andWhere('timeBlock.startDateTime < :end')
            ->andWhere('timeBlock.endDateTime > :start')
            ->setParameter('company', $company)
            ->setParameter('start', $startDateTime)
            ->setParameter('end', $endDateTime)
            ->orderBy('timeBlock.startDateTime', 'ASC');

        if (null !== $employeeId && '' !== $employeeId) {
            $qb->andWhere('employee.id = :employeeId')->setParameter('employeeId', $employeeId);
        }

        return $qb->getQuery()->getResult();
    }
}
