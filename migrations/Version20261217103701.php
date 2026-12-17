<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217103701 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Module entitlements per tenant (S01-B28).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tenant_module_entitlement (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, enabled TINYINT NOT NULL, updated_at DATETIME NOT NULL, module VARCHAR(40) NOT NULL, UNIQUE INDEX uniq_tenant_module_entitlement (tenant_id, module), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tenant_module_entitlement');
    }
}
