<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331211000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crear tabla notifications para log de notificaciones (demo)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE notifications (
                id UUID NOT NULL,
                company_id UUID NOT NULL,
                type VARCHAR(64) NOT NULL,
                channel VARCHAR(32) NOT NULL,
                recipient VARCHAR(190) DEFAULT NULL,
                payload JSON NOT NULL,
                status VARCHAR(32) NOT NULL,
                error TEXT DEFAULT NULL,
                sent_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_NOTIFICATIONS_COMPANY ON notifications (company_id)');
        $this->addSql('CREATE INDEX IDX_NOTIFICATIONS_STATUS ON notifications (status)');
        $this->addSql('CREATE INDEX IDX_NOTIFICATIONS_TYPE ON notifications (type)');
        $this->addSql('ALTER TABLE notifications ADD CONSTRAINT FK_NOTIFICATIONS_COMPANY FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notifications DROP CONSTRAINT FK_NOTIFICATIONS_COMPANY');
        $this->addSql('DROP TABLE notifications');
    }
}
