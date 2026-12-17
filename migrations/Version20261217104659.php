<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217104659 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Append-only audit log with hash chains and protecting triggers (S01-B29).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE audit_chain_head (chain VARCHAR(36) NOT NULL, sequence BIGINT UNSIGNED NOT NULL, hash VARCHAR(64) NOT NULL, anchor_sequence BIGINT UNSIGNED NOT NULL, anchor_hash VARCHAR(64) NOT NULL, PRIMARY KEY (chain)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE audit_event (id BINARY(16) NOT NULL, chain VARCHAR(36) NOT NULL, tenant_id BINARY(16) DEFAULT NULL, sequence BIGINT UNSIGNED NOT NULL, occurred_at DATETIME NOT NULL, actor_type VARCHAR(20) NOT NULL, actor_user_id BINARY(16) DEFAULT NULL, actor_membership_id BINARY(16) DEFAULT NULL, action VARCHAR(60) NOT NULL, subject_type VARCHAR(40) DEFAULT NULL, subject_id VARCHAR(64) DEFAULT NULL, metadata JSON NOT NULL, prev_hash VARCHAR(64) NOT NULL, hash VARCHAR(64) NOT NULL, INDEX idx_audit_event_tenant_time (tenant_id, occurred_at), UNIQUE INDEX uniq_audit_event_sequence (chain, sequence), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        // Rows are never changed. Deleting is possible only for the retention
        // purge, which sets @workplace_audit_purge in its own session
        // (AuditChainStore::purgeBefore). See platform-kernel spec §9.
        $this->addSql("CREATE TRIGGER audit_event_no_update BEFORE UPDATE ON audit_event FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_event is append-only'");
        $this->addSql("CREATE TRIGGER audit_event_no_delete BEFORE DELETE ON audit_event FOR EACH ROW BEGIN IF @workplace_audit_purge IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_event is append-only'; END IF; END");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TRIGGER IF EXISTS audit_event_no_update');
        $this->addSql('DROP TRIGGER IF EXISTS audit_event_no_delete');
        $this->addSql('DROP TABLE audit_chain_head');
        $this->addSql('DROP TABLE audit_event');
    }
}
