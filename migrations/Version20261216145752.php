<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216145752 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Transactional outbox for domain events (S01-B07).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE outbox_message (relayed_at DATETIME DEFAULT NULL, attempts SMALLINT UNSIGNED NOT NULL, last_error VARCHAR(500) DEFAULT NULL, id BINARY(16) NOT NULL, type VARCHAR(190) NOT NULL, payload JSON NOT NULL, tenant_id BINARY(16) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX idx_outbox_pending (relayed_at, attempts, created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE outbox_message');
    }
}
