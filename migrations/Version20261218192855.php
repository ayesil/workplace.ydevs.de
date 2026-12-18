<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218192855 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Scoped role assignments (S03-B11) and the location preset of invitations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE organisation_invitation ADD location_id BINARY(16) DEFAULT NULL');
        $this->addSql('DROP INDEX uniq_tenant_membership_role ON tenant_membership_role');
        $this->addSql("ALTER TABLE tenant_membership_role ADD scope_type VARCHAR(12) DEFAULT NULL, ADD scope_id BINARY(16) DEFAULT NULL, ADD scope_key VARCHAR(60) DEFAULT '' NOT NULL");
        $this->addSql('CREATE UNIQUE INDEX uniq_tenant_membership_role_scope ON tenant_membership_role (tenant_id, membership_id, role_id, scope_key)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE organisation_invitation DROP location_id');
        $this->addSql('DROP INDEX uniq_tenant_membership_role_scope ON tenant_membership_role');
        $this->addSql('ALTER TABLE tenant_membership_role DROP scope_type, DROP scope_id, DROP scope_key');
        $this->addSql('CREATE UNIQUE INDEX uniq_tenant_membership_role ON tenant_membership_role (tenant_id, membership_id, role_id)');
    }
}
