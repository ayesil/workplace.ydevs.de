<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218191324 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Organisation: invitations and their hashed secrets (S03-B07).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organisation_invitation (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, status VARCHAR(20) NOT NULL, department_id BINARY(16) DEFAULT NULL, team_id BINARY(16) DEFAULT NULL, role_ids JSON NOT NULL, mail_status VARCHAR(20) NOT NULL, mail_queued_at DATETIME DEFAULT NULL, mail_sent_at DATETIME DEFAULT NULL, accepted_membership_id BINARY(16) DEFAULT NULL, closed_at DATETIME DEFAULT NULL, channel VARCHAR(10) NOT NULL, email VARCHAR(254) DEFAULT NULL, first_name VARCHAR(80) DEFAULT NULL, personnel_number VARCHAR(30) DEFAULT NULL, invited_by BINARY(16) DEFAULT NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL, INDEX idx_organisation_invitation_status (tenant_id, status), INDEX idx_organisation_invitation_mail (mail_status, mail_queued_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE organisation_invitation_token (tenant_id BINARY(16) NOT NULL, invitation_id BINARY(16) NOT NULL, hash VARCHAR(64) NOT NULL, kind VARCHAR(4) NOT NULL, INDEX idx_organisation_invitation_token_invitation (invitation_id), PRIMARY KEY (hash)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organisation_invitation');
        $this->addSql('DROP TABLE organisation_invitation_token');
    }
}
