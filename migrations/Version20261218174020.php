<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218174020 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Organisation: company, locations, department tree and teams (S03-B01 … B04).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organisation_company (tenant_id BINARY(16) NOT NULL, vat_id VARCHAR(20) DEFAULT NULL, default_locale VARCHAR(5) NOT NULL, timezone VARCHAR(64) NOT NULL, id BINARY(16) NOT NULL, legal_name VARCHAR(160) NOT NULL, updated_at DATETIME NOT NULL, address_street VARCHAR(120) DEFAULT NULL, address_postal_code VARCHAR(10) DEFAULT NULL, address_city VARCHAR(80) DEFAULT NULL, address_country VARCHAR(2) DEFAULT NULL, UNIQUE INDEX uniq_organisation_company_tenant (tenant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE organisation_department (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, parent_id BINARY(16) DEFAULT NULL, path VARCHAR(400) NOT NULL, depth SMALLINT NOT NULL, code VARCHAR(20) DEFAULT NULL, head_membership_id BINARY(16) DEFAULT NULL, status VARCHAR(20) NOT NULL, name VARCHAR(80) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_organisation_department_path (tenant_id, path), INDEX idx_organisation_department_parent (tenant_id, parent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE organisation_location (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, status VARCHAR(20) NOT NULL, name VARCHAR(80) NOT NULL, bundesland VARCHAR(5) NOT NULL, timezone VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, address_street VARCHAR(120) DEFAULT NULL, address_postal_code VARCHAR(10) DEFAULT NULL, address_city VARCHAR(80) DEFAULT NULL, address_country VARCHAR(2) DEFAULT NULL, INDEX idx_organisation_location_status (tenant_id, status), UNIQUE INDEX uniq_organisation_location_name (tenant_id, name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE organisation_team (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, description VARCHAR(500) DEFAULT NULL, home_department_id BINARY(16) DEFAULT NULL, lead_membership_id BINARY(16) DEFAULT NULL, status VARCHAR(20) NOT NULL, name VARCHAR(80) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_organisation_team_name (tenant_id, name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE organisation_team_member (tenant_id BINARY(16) NOT NULL, team_id BINARY(16) NOT NULL, membership_id BINARY(16) NOT NULL, id BINARY(16) NOT NULL, added_at DATETIME NOT NULL, INDEX idx_organisation_team_member_membership (tenant_id, membership_id), UNIQUE INDEX uniq_organisation_team_member (tenant_id, team_id, membership_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organisation_company');
        $this->addSql('DROP TABLE organisation_department');
        $this->addSql('DROP TABLE organisation_location');
        $this->addSql('DROP TABLE organisation_team');
        $this->addSql('DROP TABLE organisation_team_member');
    }
}
