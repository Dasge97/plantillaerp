<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260330201000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add employee time blocks for absences, breaks, and manual blocks.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE employee_time_blocks (
                id UUID NOT NULL,
                type VARCHAR(255) NOT NULL,
                label VARCHAR(120) NOT NULL,
                notes TEXT DEFAULT NULL,
                start_date_time TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                end_date_time TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                company_id UUID NOT NULL,
                employee_id UUID NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_A8A51A179B1AD6 ON employee_time_blocks (company_id)');
        $this->addSql('CREATE INDEX IDX_A8A51A18C03F15C ON employee_time_blocks (employee_id)');
        $this->addSql('ALTER TABLE employee_time_blocks ADD CONSTRAINT FK_A8A51A179B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE employee_time_blocks ADD CONSTRAINT FK_A8A51A18C03F15C FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE employee_time_blocks DROP CONSTRAINT FK_A8A51A179B1AD6');
        $this->addSql('ALTER TABLE employee_time_blocks DROP CONSTRAINT FK_A8A51A18C03F15C');
        $this->addSql('DROP TABLE employee_time_blocks');
    }
}
