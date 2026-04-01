<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260330194333 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add company instance settings and employee working hours.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE companies ADD timezone VARCHAR(80) DEFAULT 'Europe/Madrid' NOT NULL");
        $this->addSql("ALTER TABLE companies ADD currency VARCHAR(3) DEFAULT 'EUR' NOT NULL");
        $this->addSql('ALTER TABLE companies ADD contact_phone VARCHAR(40) DEFAULT NULL');
        $this->addSql('ALTER TABLE companies ADD booking_interval_minutes INT DEFAULT 30 NOT NULL');
        $this->addSql("ALTER TABLE companies ADD brand_primary_color VARCHAR(7) DEFAULT '#285943' NOT NULL");
        $this->addSql("ALTER TABLE companies ADD brand_accent_color VARCHAR(7) DEFAULT '#17382B' NOT NULL");

        $this->addSql("ALTER TABLE employees ADD workday_start_time TIME(0) WITHOUT TIME ZONE DEFAULT '09:00:00' NOT NULL");
        $this->addSql("ALTER TABLE employees ADD workday_end_time TIME(0) WITHOUT TIME ZONE DEFAULT '18:00:00' NOT NULL");
        $this->addSql('ALTER TABLE employees ADD works_on_monday BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE employees ADD works_on_tuesday BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE employees ADD works_on_wednesday BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE employees ADD works_on_thursday BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE employees ADD works_on_friday BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE employees ADD works_on_saturday BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE employees ADD works_on_sunday BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE employees DROP workday_start_time');
        $this->addSql('ALTER TABLE employees DROP workday_end_time');
        $this->addSql('ALTER TABLE employees DROP works_on_monday');
        $this->addSql('ALTER TABLE employees DROP works_on_tuesday');
        $this->addSql('ALTER TABLE employees DROP works_on_wednesday');
        $this->addSql('ALTER TABLE employees DROP works_on_thursday');
        $this->addSql('ALTER TABLE employees DROP works_on_friday');
        $this->addSql('ALTER TABLE employees DROP works_on_saturday');
        $this->addSql('ALTER TABLE employees DROP works_on_sunday');

        $this->addSql('ALTER TABLE companies DROP timezone');
        $this->addSql('ALTER TABLE companies DROP currency');
        $this->addSql('ALTER TABLE companies DROP contact_phone');
        $this->addSql('ALTER TABLE companies DROP booking_interval_minutes');
        $this->addSql('ALTER TABLE companies DROP brand_primary_color');
        $this->addSql('ALTER TABLE companies DROP brand_accent_color');
    }
}
