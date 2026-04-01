<?php

namespace App\Modules\Inventory\Infrastructure\Persistence\Doctrine;

use App\Modules\Inventory\Domain\Entity\InventoryItem;
use App\Modules\Inventory\Domain\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<InventoryItem>
 */
final class InventoryItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InventoryItem::class);
    }

    public function findOneByProduct(Product $product): ?InventoryItem
    {
        return $this->createQueryBuilder('inventoryItem')
            ->andWhere('inventoryItem.product = :product')
            ->setParameter('product', $product)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
