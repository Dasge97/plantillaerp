<?php

namespace App\Modules\Reservations\Infrastructure\Persistence\Doctrine;

use App\Core\User\Domain\Entity\User;
use App\Core\User\Domain\Enum\UserRole;
use App\Core\Company\Domain\Entity\Company;
use App\Modules\Clients\Domain\Entity\Client;
use App\Modules\Reservations\Domain\Entity\Reservation;
use App\Modules\Reservations\Domain\Enum\ReservationStatus;
use App\Modules\Staff\Domain\Entity\Employee;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /** @return list<Reservation> */
    public function findVisibleForUser(User $user, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.client', 'client')->addSelect('client')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->leftJoin('employee.user', 'employeeUser')->addSelect('employeeUser')
            ->andWhere('reservation.company = :company')
            ->setParameter('company', $user->getCompany())
            ->orderBy('reservation.startDateTime', 'DESC');

        if (!in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $qb
                ->andWhere('employeeUser = :user')
                ->setParameter('user', $user);
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('reservation.status = :status')->setParameter('status', ReservationStatus::from($filters['status']));
        }

        if (!empty($filters['employee']) && in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $qb->andWhere('employee.id = :employeeId')->setParameter('employeeId', $filters['employee']);
        }

        if (!empty($filters['code'])) {
            $qb->andWhere('reservation.code LIKE :code')->setParameter('code', '%' . strtoupper((string) $filters['code']) . '%');
        }

        if (!empty($filters['date'])) {
            $startOfDay = new DateTimeImmutable($filters['date'] . ' 00:00:00');
            $endOfDay = new DateTimeImmutable($filters['date'] . ' 23:59:59');
            $qb
                ->andWhere('reservation.startDateTime BETWEEN :startOfDay AND :endOfDay')
                ->setParameter('startOfDay', $startOfDay)
                ->setParameter('endOfDay', $endOfDay);
        }

        return $qb->getQuery()->getResult();
    }

    public function countVisibleForUser(User $user): int
    {
        $qb = $this->createQueryBuilder('reservation')
            ->select('COUNT(reservation.id)')
            ->leftJoin('reservation.employee', 'employee')
            ->leftJoin('employee.user', 'employeeUser')
            ->andWhere('reservation.company = :company')
            ->setParameter('company', $user->getCompany());

        if (!in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $qb
                ->andWhere('employeeUser = :user')
                ->setParameter('user', $user);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /** @return list<Reservation> */
    public function findConfirmedBetween(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        return $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.client', 'client')->addSelect('client')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->andWhere('reservation.status = :status')
            ->andWhere('reservation.startDateTime BETWEEN :start AND :end')
            ->setParameter('status', ReservationStatus::CONFIRMED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('reservation.startDateTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function hasOverlap(Employee $employee, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?Reservation $excludedReservation = null): bool
    {
        $qb = $this->createQueryBuilder('reservation')
            ->select('COUNT(reservation.id)')
            ->andWhere('reservation.employee = :employee')
            ->andWhere('reservation.status != :cancelled')
            ->andWhere('reservation.startDateTime < :endDateTime')
            ->andWhere('reservation.endDateTime > :startDateTime')
            ->setParameter('employee', $employee)
            ->setParameter('cancelled', ReservationStatus::CANCELLED)
            ->setParameter('startDateTime', $startDateTime)
            ->setParameter('endDateTime', $endDateTime);

        if (null !== $excludedReservation) {
            $qb
                ->andWhere('reservation != :excludedReservation')
                ->setParameter('excludedReservation', $excludedReservation);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function findOneByCode(string $code): ?Reservation
    {
        return $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.client', 'client')->addSelect('client')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->andWhere('reservation.code = :code')
            ->setParameter('code', strtoupper($code))
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<Reservation> */
    public function findAgendaForUser(User $user, DateTimeImmutable $date, ?string $employeeId = null): array
    {
        $startOfDay = new DateTimeImmutable($date->format('Y-m-d') . ' 00:00:00');
        $endOfDay = new DateTimeImmutable($date->format('Y-m-d') . ' 23:59:59');

        $qb = $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.client', 'client')->addSelect('client')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->leftJoin('employee.user', 'employeeUser')->addSelect('employeeUser')
            ->andWhere('reservation.company = :company')
            ->andWhere('reservation.startDateTime BETWEEN :startOfDay AND :endOfDay')
            ->setParameter('company', $user->getCompany())
            ->setParameter('startOfDay', $startOfDay)
            ->setParameter('endOfDay', $endOfDay)
            ->orderBy('reservation.startDateTime', 'ASC');

        if (!in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $qb
                ->andWhere('employeeUser = :user')
                ->setParameter('user', $user);
        } elseif (null !== $employeeId && '' !== $employeeId) {
            $qb
                ->andWhere('employee.id = :employeeId')
                ->setParameter('employeeId', $employeeId);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<Reservation> */
    public function findHistoryForClient(Client $client): array
    {
        return $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->andWhere('reservation.client = :client')
            ->setParameter('client', $client)
            ->orderBy('reservation.startDateTime', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Reservation> */
    public function findForRange(User $user, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?string $employeeId = null): array
    {
        $qb = $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.client', 'client')->addSelect('client')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->leftJoin('employee.user', 'employeeUser')->addSelect('employeeUser')
            ->andWhere('reservation.company = :company')
            ->andWhere('reservation.startDateTime BETWEEN :start AND :end')
            ->setParameter('company', $user->getCompany())
            ->setParameter('start', $startDateTime)
            ->setParameter('end', $endDateTime)
            ->orderBy('reservation.startDateTime', 'ASC');

        if (!in_array(UserRole::ADMIN->value, $user->getRoles(), true)) {
            $qb
                ->andWhere('employeeUser = :user')
                ->setParameter('user', $user);
        } elseif (null !== $employeeId && '' !== $employeeId) {
            $qb
                ->andWhere('employee.id = :employeeId')
                ->setParameter('employeeId', $employeeId);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<Reservation> */
    public function findAgendaForCompany(Company $company, DateTimeImmutable $date, ?string $employeeId = null): array
    {
        return $this->findForCompanyRange(
            $company,
            new DateTimeImmutable($date->format('Y-m-d') . ' 00:00:00'),
            new DateTimeImmutable($date->format('Y-m-d') . ' 23:59:59'),
            $employeeId,
        );
    }

    /** @return list<Reservation> */
    public function findForCompanyRange(Company $company, DateTimeImmutable $startDateTime, DateTimeImmutable $endDateTime, ?string $employeeId = null): array
    {
        $qb = $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.client', 'client')->addSelect('client')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->andWhere('reservation.company = :company')
            ->andWhere('reservation.startDateTime BETWEEN :start AND :end')
            ->setParameter('company', $company)
            ->setParameter('start', $startDateTime)
            ->setParameter('end', $endDateTime)
            ->orderBy('reservation.startDateTime', 'ASC');

        if (null !== $employeeId && '' !== $employeeId) {
            $qb->andWhere('employee.id = :employeeId')->setParameter('employeeId', $employeeId);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<Reservation> */
    public function findUpcomingForClient(Client $client): array
    {
        return $this->createQueryBuilder('reservation')
            ->leftJoin('reservation.service', 'service')->addSelect('service')
            ->leftJoin('reservation.employee', 'employee')->addSelect('employee')
            ->andWhere('reservation.client = :client')
            ->andWhere('reservation.startDateTime >= :now')
            ->setParameter('client', $client)
            ->setParameter('now', new DateTimeImmutable())
            ->orderBy('reservation.startDateTime', 'ASC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
    }
}
