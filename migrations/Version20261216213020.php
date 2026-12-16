<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216213020 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tenant settings and password reset tokens (S01-B10, S01-B17).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE identity_password_reset_token (id BINARY(16) NOT NULL, user_id BINARY(16) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME DEFAULT NULL, token_hash VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_identity_password_reset_token_user (user_id), UNIQUE INDEX uniq_identity_password_reset_token_hash (token_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tenant_setting (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, value JSON NOT NULL, name VARCHAR(64) NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_tenant_setting_name (tenant_id, name), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE identity_password_reset_token');
        $this->addSql('DROP TABLE tenant_setting');
    }
}
