<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331203000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove optional service link from products (inventory independiente de servicios)';
    }

    public function up(Schema $schema): void
    {
        // Drop FK and column service_id if exists
        $this->addSql('ALTER TABLE products DROP CONSTRAINT IF EXISTS FK_PRODUCTS_SERVICE');
        $this->addSql('ALTER TABLE products DROP COLUMN IF EXISTS service_id');
        $this->addSql('DROP INDEX IF EXISTS UNIQ_PRODUCTS_SERVICE');
    }

    public function down(Schema $schema): void
    {
        // Recreate column and constraint (nullable)
        $this->addSql('ALTER TABLE products ADD service_id UUID DEFAULT NULL');
        $this->addSql('ALTER TABLE products ADD CONSTRAINT FK_PRODUCTS_SERVICE FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PRODUCTS_SERVICE ON products (service_id)');
    }
}
