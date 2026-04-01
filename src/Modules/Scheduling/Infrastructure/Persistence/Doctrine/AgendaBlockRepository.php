<?php

namespace App\Modules\Scheduling\Infrastructure\Persistence\Doctrine;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Scheduling\Domain\Entity\AgendaBlock;
use App\Modules\Scheduling\Domain\Enum\AgendaBlockType;
use App\Modules\Staff\Domain\Entity\Employee;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\UuidV7;

/**
 * @extends ServiceEntityRepository<AgendaBlock>
 */
class AgendaBlockRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AgendaBlock::class);
    }

    /** @param list<string> $employeeIds */
    public function deleteForRange(Company $company, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, array $employeeIds = []): void
    {
        $qb = $this->createQueryBuilder('block')
            ->delete()
            ->andWhere('block.company = :company')
            ->andWhere('block.startDateTime < :end')
            ->andWhere('block.endDateTime > :start')
            ->setParameter('company', $company)
            ->setParameter('start', $startDateTime)
            ->setParameter('end', $endDateTime);

        if ($employeeIds !== []) {
            $qb->andWhere('block.employee IN (:employeeIds)')->setParameter('employeeIds', $employeeIds);
        }

        $qb->getQuery()->execute();
    }

    /** @return list<AgendaBlock> */
    public function findForRange(Company $company, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?string $employeeId = null): array
    {
        $qb = $this->createQueryBuilder('block')
            ->leftJoin('block.employee', 'employee')->addSelect('employee')
            ->andWhere('block.company = :company')
            ->andWhere('block.startDateTime < :end')
            ->andWhere('block.endDateTime > :start')
            ->setParameter('company', $company)
            ->setParameter('start', $startDateTime)
            ->setParameter('end', $endDateTime)
            ->orderBy('block.startDateTime', 'ASC');

        if (null !== $employeeId && '' !== $employeeId) {
            $qb->andWhere('employee.id = :employeeId')->setParameter('employeeId', $employeeId);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<AgendaBlock> */
    public function findOverlappingBusyOrBlocked(Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime): array
    {
        return $this->createQueryBuilder('block')
            ->andWhere('block.employee = :employee')
            ->andWhere('block.startDateTime < :end')
            ->andWhere('block.endDateTime > :start')
            ->andWhere('block.type IN (:types)')
            ->setParameter('employee', $employee)
            ->setParameter('start', $startDateTime)
            ->setParameter('end', $endDateTime)
            ->setParameter('types', [AgendaBlockType::RESERVATION, AgendaBlockType::MANUAL_BLOCK])
            ->orderBy('block.startDateTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @param list<AgendaBlock> $blocks */
    public function saveAll(iterable $blocks): void
    {
        $em = $this->getEntityManager();
        foreach ($blocks as $block) {
            $em->persist($block);
        }
        $em->flush();
    }
}
