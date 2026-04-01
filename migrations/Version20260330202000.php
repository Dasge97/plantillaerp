<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260330202000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add internal notes to reservations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservations ADD internal_notes TEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservations DROP internal_notes');
    }
}
