<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217120452 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Break-glass grants and the platform operator flag (S01-B34).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE platform_break_glass_grant (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, operator_id BINARY(16) NOT NULL, expires_at DATETIME NOT NULL, entered_at DATETIME DEFAULT NULL, ended_at DATETIME DEFAULT NULL, end_reason VARCHAR(20) DEFAULT NULL, reason VARCHAR(200) NOT NULL, ticket VARCHAR(60) NOT NULL, minutes SMALLINT NOT NULL, entry_token_hash VARCHAR(64) NOT NULL, started_at DATETIME NOT NULL, INDEX idx_break_glass_open (ended_at, expires_at), UNIQUE INDEX uniq_break_glass_entry_token (entry_token_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE identity_user ADD platform_operator TINYINT DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE platform_break_glass_grant');
        $this->addSql('ALTER TABLE identity_user DROP platform_operator');
    }
}
