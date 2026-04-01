<?php

namespace App\Modules\Inventory\Domain\Entity;

use App\Core\User\Domain\Entity\User;
use App\Modules\Inventory\Infrastructure\Persistence\Doctrine\InventoryMovementRepository;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: InventoryMovementRepository::class)]
#[ORM\Table(name: 'inventory_movements')]
#[ORM\HasLifecycleCallbacks]
class InventoryMovement
{
    use TimestampableTrait;

    public const TYPE_IN = 'in';
    public const TYPE_OUT = 'out';
    public const TYPE_ADJUST = 'adjust';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private InventoryItem $inventoryItem;

    #[ORM\Column(length: 16)]
    private string $type;

    #[ORM\Column]
    private int $quantity;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $referenceType = null;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?UuidV7 $referenceId = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    public function __construct(InventoryItem $inventoryItem, string $type, int $quantity)
    {
        $this->id = new UuidV7();
        $this->inventoryItem = $inventoryItem;
        $this->type = $type;
        $this->quantity = $quantity;
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getInventoryItem(): InventoryItem
    {
        return $this->inventoryItem;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setReason(?string $reason): void
    {
        $this->reason = $reason !== null ? trim($reason) : null;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReference(?string $type, ?UuidV7 $id): void
    {
        $this->referenceType = $type !== null ? trim($type) : null;
        $this->referenceId = $id;
    }

    public function getReferenceType(): ?string
    {
        return $this->referenceType;
    }

    public function getReferenceId(): ?UuidV7
    {
        return $this->referenceId;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }
}
