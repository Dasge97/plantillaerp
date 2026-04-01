<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331193000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Inventario: productos, items y movimientos con enlace opcional a servicios';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE products (
                id UUID NOT NULL,
                company_id UUID NOT NULL,
                service_id UUID DEFAULT NULL,
                sku VARCHAR(64) NOT NULL,
                name VARCHAR(160) NOT NULL,
                description TEXT DEFAULT NULL,
                units_per_reservation INT NOT NULL DEFAULT 1,
                is_active BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_PRODUCTS_COMPANY ON products (company_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PRODUCTS_COMPANY_SKU ON products (company_id, sku)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PRODUCTS_SERVICE ON products (service_id)');
        $this->addSql('ALTER TABLE products ADD CONSTRAINT FK_PRODUCTS_COMPANY FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE products ADD CONSTRAINT FK_PRODUCTS_SERVICE FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql(<<<'SQL'
            CREATE TABLE inventory_items (
                id UUID NOT NULL,
                product_id UUID NOT NULL,
                stock_current INT NOT NULL DEFAULT 0,
                stock_minimum INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_INVENTORY_ITEMS_PRODUCT ON inventory_items (product_id)');
        $this->addSql('ALTER TABLE inventory_items ADD CONSTRAINT FK_INVENTORY_ITEMS_PRODUCT FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql(<<<'SQL'
            CREATE TABLE inventory_movements (
                id UUID NOT NULL,
                inventory_item_id UUID NOT NULL,
                type VARCHAR(16) NOT NULL,
                quantity INT NOT NULL,
                reason VARCHAR(180) DEFAULT NULL,
                reference_type VARCHAR(64) DEFAULT NULL,
                reference_id UUID DEFAULT NULL,
                user_id UUID DEFAULT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_INVENTORY_MOVEMENTS_ITEM ON inventory_movements (inventory_item_id)');
        $this->addSql('CREATE INDEX IDX_INVENTORY_MOVEMENTS_CREATED ON inventory_movements (created_at)');
        $this->addSql('CREATE INDEX IDX_INVENTORY_MOVEMENTS_REF_ID ON inventory_movements (reference_id)');
        $this->addSql('ALTER TABLE inventory_movements ADD CONSTRAINT FK_INVENTORY_MOVEMENTS_ITEM FOREIGN KEY (inventory_item_id) REFERENCES inventory_items (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE inventory_movements ADD CONSTRAINT FK_INVENTORY_MOVEMENTS_USER FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE inventory_movements DROP CONSTRAINT FK_INVENTORY_MOVEMENTS_ITEM');
        $this->addSql('ALTER TABLE inventory_movements DROP CONSTRAINT FK_INVENTORY_MOVEMENTS_USER');
        $this->addSql('ALTER TABLE inventory_items DROP CONSTRAINT FK_INVENTORY_ITEMS_PRODUCT');
        $this->addSql('ALTER TABLE products DROP CONSTRAINT FK_PRODUCTS_COMPANY');
        $this->addSql('ALTER TABLE products DROP CONSTRAINT FK_PRODUCTS_SERVICE');
        $this->addSql('DROP TABLE inventory_movements');
        $this->addSql('DROP TABLE inventory_items');
        $this->addSql('DROP TABLE products');
    }
}
