<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218204202 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Subject data exports (S03-B18).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organisation_subject_export (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, status VARCHAR(20) NOT NULL, ready_at DATETIME DEFAULT NULL, expires_at DATETIME NOT NULL, subject_membership_id BINARY(16) NOT NULL, requested_by BINARY(16) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_organisation_subject_export_status (tenant_id, status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organisation_subject_export');
    }
}
