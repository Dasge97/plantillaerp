<?php

namespace App\Modules\Inventory\Domain\Entity;

use App\Modules\Inventory\Infrastructure\Persistence\Doctrine\InventoryItemRepository;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use LogicException;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: InventoryItemRepository::class)]
#[ORM\Table(name: 'inventory_items')]
#[ORM\HasLifecycleCallbacks]
class InventoryItem
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Product $product;

    #[ORM\Column(options: ['default' => 0])]
    private int $stockCurrent = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $stockMinimum = 0;

    public function __construct(Product $product)
    {
        $this->id = new UuidV7();
        $this->product = $product;
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getStockCurrent(): int
    {
        return $this->stockCurrent;
    }

    public function getStockMinimum(): int
    {
        return $this->stockMinimum;
    }

    public function setStockCurrent(int $stock): void
    {
        $this->stockCurrent = max(0, $stock);
    }

    public function setStockMinimum(int $stockMinimum): void
    {
        $this->stockMinimum = max(0, $stockMinimum);
    }

    public function increase(int $quantity): void
    {
        if ($quantity < 1) {
            throw new LogicException('La cantidad debe ser positiva.');
        }
        $this->stockCurrent += $quantity;
    }

    public function decrease(int $quantity): void
    {
        if ($quantity < 1) {
            throw new LogicException('La cantidad debe ser positiva.');
        }
        if ($quantity > $this->stockCurrent) {
            throw new LogicException('Stock insuficiente.');
        }
        $this->stockCurrent -= $quantity;
    }

    public function adjust(int $delta): void
    {
        $newStock = $this->stockCurrent + $delta;
        if ($newStock < 0) {
            throw new LogicException('Stock insuficiente.');
        }
        $this->stockCurrent = $newStock;
    }
}
