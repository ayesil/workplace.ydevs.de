<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217090229 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Permissions, roles and role assignments (S01-B24, S01-B25).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE permission (name VARCHAR(120) NOT NULL, description VARCHAR(255) NOT NULL, administrative TINYINT NOT NULL, synced_at DATETIME NOT NULL, PRIMARY KEY (name)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tenant_membership_role (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, membership_id BINARY(16) NOT NULL, role_id BINARY(16) NOT NULL, assigned_at DATETIME NOT NULL, INDEX idx_tenant_membership_role_role (tenant_id, role_id), UNIQUE INDEX uniq_tenant_membership_role (tenant_id, membership_id, role_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tenant_role (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, name VARCHAR(80) NOT NULL, template VARCHAR(20) DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_tenant_role_name (tenant_id, name), UNIQUE INDEX uniq_tenant_role_template (tenant_id, template), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE tenant_role_permission (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, permission VARCHAR(120) NOT NULL, role_id BINARY(16) NOT NULL, INDEX idx_tenant_role_permission_name (tenant_id, permission), UNIQUE INDEX uniq_tenant_role_permission (tenant_id, role_id, permission), INDEX IDX_6C71F0EDD60322AC (role_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE tenant_role_permission ADD FOREIGN KEY (role_id) REFERENCES tenant_role (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // The child table goes first, which also removes its unnamed foreign key.
        $this->addSql('DROP TABLE tenant_role_permission');
        $this->addSql('DROP TABLE tenant_membership_role');
        $this->addSql('DROP TABLE tenant_role');
        $this->addSql('DROP TABLE permission');
    }
}
