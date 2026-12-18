<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218185601 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Organisation: profiles of members (S03-B05).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organisation_profile (tenant_id BINARY(16) NOT NULL, membership_id BINARY(16) NOT NULL, job_title VARCHAR(80) DEFAULT NULL, department_id BINARY(16) DEFAULT NULL, location_id BINARY(16) DEFAULT NULL, manager_membership_id BINARY(16) DEFAULT NULL, personnel_number VARCHAR(30) DEFAULT NULL, start_date DATE DEFAULT NULL, id BINARY(16) NOT NULL, updated_at DATETIME NOT NULL, INDEX idx_organisation_profile_department (tenant_id, department_id), INDEX idx_organisation_profile_location (tenant_id, location_id), INDEX idx_organisation_profile_manager (tenant_id, manager_membership_id), UNIQUE INDEX uniq_organisation_profile_membership (tenant_id, membership_id), UNIQUE INDEX uniq_organisation_profile_personnel_number (tenant_id, personnel_number), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organisation_profile');
    }
}
