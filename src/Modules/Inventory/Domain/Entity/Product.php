<?php

namespace App\Modules\Inventory\Domain\Entity;

use App\Core\Company\Domain\Entity\Company;
use App\Modules\Inventory\Infrastructure\Persistence\Doctrine\ProductRepository;
use App\Shared\Domain\Contract\CompanyAwareInterface;
use App\Shared\Domain\Model\TimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\UuidV7;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'products')]
#[ORM\HasLifecycleCallbacks]
class Product implements CompanyAwareInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private UuidV7 $id;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Company $company;

    #[ORM\Column(length: 64)]
    private string $sku;

    #[ORM\Column(length: 160)]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    public function __construct(Company $company, string $sku, string $name)
    {
        $this->id = new UuidV7();
        $this->company = $company;
        $this->changeSku($sku);
        $this->rename($name);
    }

    public function getId(): UuidV7
    {
        return $this->id;
    }

    public function getCompany(): Company
    {
        return $this->company;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function changeSku(string $sku): void
    {
        $this->sku = trim($sku);
    }

    /** Symfony Forms uses setSku by convention. */
    public function setSku(string $sku): void
    {
        $this->changeSku($sku);
    }

    public function rename(string $name): void
    {
        $this->name = trim($name);
    }

    /** Symfony Forms uses setName by convention. */
    public function setName(string $name): void
    {
        $this->rename($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function describe(?string $description): void
    {
        $this->description = $description !== null ? trim($description) : null;
    }

    /** Symfony Forms uses setDescription by convention. */
    public function setDescription(?string $description): void
    {
        $this->describe($description);
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function activate(): void
    {
        $this->isActive = true;
    }

    public function deactivate(): void
    {
        $this->isActive = false;
    }
}
