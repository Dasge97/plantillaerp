<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260331220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crear tabla notification_settings para ajustes de notificaciones';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE notification_settings (
                id UUID NOT NULL,
                company_id UUID NOT NULL,
                sms_enabled BOOLEAN NOT NULL DEFAULT TRUE,
                email_enabled BOOLEAN NOT NULL DEFAULT TRUE,
                reminder_enabled BOOLEAN NOT NULL DEFAULT TRUE,
                reminder_hours INT NOT NULL DEFAULT 24,
                confirmation_enabled BOOLEAN NOT NULL DEFAULT TRUE,
                cancellation_enabled BOOLEAN NOT NULL DEFAULT TRUE,
                stock_low_enabled BOOLEAN NOT NULL DEFAULT TRUE,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                PRIMARY KEY(id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_NOTIFICATION_SETTINGS_COMPANY ON notification_settings (company_id)');
        $this->addSql('ALTER TABLE notification_settings ADD CONSTRAINT FK_NOTIFICATION_SETTINGS_COMPANY FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notification_settings DROP CONSTRAINT FK_NOTIFICATION_SETTINGS_COMPANY');
        $this->addSql('DROP TABLE notification_settings');
    }
}
