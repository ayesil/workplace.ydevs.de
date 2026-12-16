<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216124239 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Platform kernel: tenants, user accounts and memberships (Step 01).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE identity_user (id BINARY(16) NOT NULL, email VARCHAR(254) DEFAULT NULL, display_name VARCHAR(120) NOT NULL, password_hash VARCHAR(255) DEFAULT NULL, locale VARCHAR(10) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_identity_user_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tenant (id BINARY(16) NOT NULL, slug VARCHAR(40) NOT NULL, name VARCHAR(160) NOT NULL, country VARCHAR(2) NOT NULL, locale VARCHAR(10) NOT NULL, timezone VARCHAR(64) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_tenant_slug (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tenant_membership (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, user_id BINARY(16) NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, joined_at DATETIME DEFAULT NULL, INDEX idx_tenant_membership_status (tenant_id, status), UNIQUE INDEX uniq_tenant_membership_user (tenant_id, user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE identity_user');
        $this->addSql('DROP TABLE tenant');
        $this->addSql('DROP TABLE tenant_membership');
    }
}
