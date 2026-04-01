<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create agenda_blocks table for materialized schedule blocks';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE agenda_blocks (
                id UUID NOT NULL,
                type VARCHAR(32) NOT NULL,
                status VARCHAR(32) NOT NULL,
                source_id UUID DEFAULT NULL,
                start_date_time TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                end_date_time TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                company_id UUID NOT NULL,
                employee_id UUID NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_7DF21D75979B1AD6 ON agenda_blocks (company_id)');
        $this->addSql('CREATE INDEX IDX_7DF21D758C03F15C ON agenda_blocks (employee_id)');
        $this->addSql('CREATE INDEX IDX_7DF21D75A76ED395 ON agenda_blocks (source_id)');
        $this->addSql('CREATE INDEX IDX_7DF21D75E3A3F47C0AA76E72 ON agenda_blocks (employee_id, start_date_time)');
        $this->addSql('ALTER TABLE agenda_blocks ADD CONSTRAINT FK_7DF21D75979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE agenda_blocks ADD CONSTRAINT FK_7DF21D758C03F15C FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE agenda_blocks DROP CONSTRAINT FK_7DF21D75979B1AD6');
        $this->addSql('ALTER TABLE agenda_blocks DROP CONSTRAINT FK_7DF21D758C03F15C');
        $this->addSql('DROP TABLE agenda_blocks');
    }
}
