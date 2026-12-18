<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218202605 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Erasure reports and the deactivation date of memberships (S03-B16, B19).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organisation_erasure_report (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, subject_membership_id BINARY(16) NOT NULL, requested_by BINARY(16) DEFAULT NULL, erasure_trigger VARCHAR(20) NOT NULL, reason VARCHAR(500) NOT NULL, counts JSON NOT NULL, executed_at DATETIME NOT NULL, INDEX idx_organisation_erasure_report_time (tenant_id, executed_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE tenant_membership ADD suspended_at DATETIME DEFAULT NULL');
        // The retention period of people deactivated before this release starts now.
        $this->addSql("UPDATE tenant_membership SET suspended_at = UTC_TIMESTAMP() WHERE status = 'suspended'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organisation_erasure_report');
        $this->addSql('ALTER TABLE tenant_membership DROP suspended_at');
    }
}
