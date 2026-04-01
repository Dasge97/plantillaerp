<?php

namespace App\Modules\Inventory\Infrastructure\Persistence\Doctrine;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Inventory\Domain\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
final class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findOneBySku(Company $company, string $sku): ?Product
    {
        return $this->createQueryBuilder('product')
            ->andWhere('product.company = :company')
            ->andWhere('product.sku = :sku')
            ->setParameter('company', $company)
            ->setParameter('sku', $sku)
            ->getQuery()
            ->getOneOrNullResult();
    }

}
