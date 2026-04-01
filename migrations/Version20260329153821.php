<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260329153821 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE clients (
              id UUID NOT NULL,
              name VARCHAR(120) NOT NULL,
              phone VARCHAR(40) NOT NULL,
              notes TEXT DEFAULT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              company_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_C82E74979B1AD6 ON clients (company_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE companies (
              id UUID NOT NULL,
              name VARCHAR(120) NOT NULL,
              slug VARCHAR(80) NOT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_company_slug ON companies (slug)');
        $this->addSql(<<<'SQL'
            CREATE TABLE employees (
              id UUID NOT NULL,
              name VARCHAR(120) NOT NULL,
              is_active BOOLEAN DEFAULT true NOT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              company_id UUID NOT NULL,
              user_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_BA82C300979B1AD6 ON employees (company_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BA82C300A76ED395 ON employees (user_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE employees_services (
              employee_id UUID NOT NULL,
              service_id UUID NOT NULL,
              PRIMARY KEY (employee_id, service_id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_D032F158C03F15C ON employees_services (employee_id)');
        $this->addSql('CREATE INDEX IDX_D032F15ED5CA9E6 ON employees_services (service_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE reservations (
              id UUID NOT NULL,
              start_date_time TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              end_date_time TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              status VARCHAR(255) NOT NULL,
              code VARCHAR(32) NOT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              company_id UUID NOT NULL,
              client_id UUID NOT NULL,
              service_id UUID NOT NULL,
              employee_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_4DA239979B1AD6 ON reservations (company_id)');
        $this->addSql('CREATE INDEX IDX_4DA23919EB6921 ON reservations (client_id)');
        $this->addSql('CREATE INDEX IDX_4DA239ED5CA9E6 ON reservations (service_id)');
        $this->addSql('CREATE INDEX IDX_4DA2398C03F15C ON reservations (employee_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_reservation_code ON reservations (code)');
        $this->addSql(<<<'SQL'
            CREATE TABLE services (
              id UUID NOT NULL,
              name VARCHAR(120) NOT NULL,
              duration_minutes INT NOT NULL,
              is_active BOOLEAN DEFAULT true NOT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              price_amount_in_cents INT NOT NULL,
              price_currency VARCHAR(3) NOT NULL,
              company_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_7332E169979B1AD6 ON services (company_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE users (
              id UUID NOT NULL,
              email VARCHAR(180) NOT NULL,
              roles JSON NOT NULL,
              password VARCHAR(255) NOT NULL,
              is_active BOOLEAN DEFAULT true NOT NULL,
              created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
              company_id UUID NOT NULL,
              PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_1483A5E9979B1AD6 ON users (company_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_email ON users (email)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
              clients
            ADD
              CONSTRAINT FK_C82E74979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              employees
            ADD
              CONSTRAINT FK_BA82C300979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              employees
            ADD
              CONSTRAINT FK_BA82C300A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              employees_services
            ADD
              CONSTRAINT FK_D032F158C03F15C FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              employees_services
            ADD
              CONSTRAINT FK_D032F15ED5CA9E6 FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              reservations
            ADD
              CONSTRAINT FK_4DA239979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              reservations
            ADD
              CONSTRAINT FK_4DA23919EB6921 FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              reservations
            ADD
              CONSTRAINT FK_4DA239ED5CA9E6 FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              reservations
            ADD
              CONSTRAINT FK_4DA2398C03F15C FOREIGN KEY (employee_id) REFERENCES employees (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              services
            ADD
              CONSTRAINT FK_7332E169979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
              users
            ADD
              CONSTRAINT FK_1483A5E9979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE clients DROP CONSTRAINT FK_C82E74979B1AD6');
        $this->addSql('ALTER TABLE employees DROP CONSTRAINT FK_BA82C300979B1AD6');
        $this->addSql('ALTER TABLE employees DROP CONSTRAINT FK_BA82C300A76ED395');
        $this->addSql('ALTER TABLE employees_services DROP CONSTRAINT FK_D032F158C03F15C');
        $this->addSql('ALTER TABLE employees_services DROP CONSTRAINT FK_D032F15ED5CA9E6');
        $this->addSql('ALTER TABLE reservations DROP CONSTRAINT FK_4DA239979B1AD6');
        $this->addSql('ALTER TABLE reservations DROP CONSTRAINT FK_4DA23919EB6921');
        $this->addSql('ALTER TABLE reservations DROP CONSTRAINT FK_4DA239ED5CA9E6');
        $this->addSql('ALTER TABLE reservations DROP CONSTRAINT FK_4DA2398C03F15C');
        $this->addSql('ALTER TABLE services DROP CONSTRAINT FK_7332E169979B1AD6');
        $this->addSql('ALTER TABLE users DROP CONSTRAINT FK_1483A5E9979B1AD6');
        $this->addSql('DROP TABLE clients');
        $this->addSql('DROP TABLE companies');
        $this->addSql('DROP TABLE employees');
        $this->addSql('DROP TABLE employees_services');
        $this->addSql('DROP TABLE reservations');
        $this->addSql('DROP TABLE services');
        $this->addSql('DROP TABLE users');
    }
}
