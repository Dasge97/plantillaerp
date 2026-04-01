<?php

namespace App\Modules\Inventory\Infrastructure\Persistence\Doctrine;

use App\Modules\Inventory\Domain\Entity\InventoryMovement;
use App\Modules\Inventory\Domain\Entity\InventoryItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<InventoryMovement>
 */
final class InventoryMovementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InventoryMovement::class);
    }
    /** @return list<InventoryMovement> */
    public function findRecentByItem(InventoryItem $item, int $limit = 20): array
    {
        return $this->createQueryBuilder('movement')
            ->andWhere('movement.inventoryItem = :item')
            ->setParameter('item', $item)
            ->orderBy('movement.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
