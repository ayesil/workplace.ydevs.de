<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218200652 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Setup wizard state per tenant (S03-B13).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organisation_setup_state (tenant_id BINARY(16) NOT NULL, step SMALLINT NOT NULL, answers JSON NOT NULL, applied_keys JSON NOT NULL, applied_at DATETIME DEFAULT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (tenant_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE organisation_setup_state');
    }
}
