<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218195523 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Company days off per tenant or location (S03-B14).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organisation_company_day (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, location_id BINARY(16) DEFAULT NULL, day DATE NOT NULL, name VARCHAR(80) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_organisation_company_day_date (tenant_id, day), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organisation_company_day');
    }
}
