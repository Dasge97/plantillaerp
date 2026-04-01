<?php

namespace App\Modules\Clients\Infrastructure\Persistence\Doctrine;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Clients\Domain\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Client>
 */
final class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    /** @return list<Client> */
    public function findByCompany(Company $company): array
    {
        return $this->createQueryBuilder('client')
            ->andWhere('client.company = :company')
            ->setParameter('company', $company)
            ->orderBy('client.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countByCompany(Company $company): int
    {
        return (int) $this->createQueryBuilder('client')
            ->select('COUNT(client.id)')
            ->andWhere('client.company = :company')
            ->setParameter('company', $company)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findOneByCompanyAndPhone(Company $company, string $phone): ?Client
    {
        return $this->createQueryBuilder('client')
            ->andWhere('client.company = :company')
            ->andWhere('client.phone = :phone')
            ->setParameter('company', $company)
            ->setParameter('phone', trim($phone))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
