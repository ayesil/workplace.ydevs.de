<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216205255 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Database sessions and server-side sign-in records (S01-B15).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE identity_user_session (id BINARY(16) NOT NULL, tenant_id BINARY(16) NOT NULL, user_id BINARY(16) NOT NULL, membership_id BINARY(16) NOT NULL, last_seen_at DATETIME NOT NULL, ended_at DATETIME DEFAULT NULL, end_reason VARCHAR(20) DEFAULT NULL, user_agent_family VARCHAR(40) NOT NULL, ip_prefix VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, mfa_passed TINYINT NOT NULL, INDEX idx_identity_user_session_user (tenant_id, user_id), INDEX idx_identity_user_session_last_seen (last_seen_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE http_session (sess_id VARBINARY(128) NOT NULL, sess_data LONGBLOB NOT NULL, sess_lifetime INT UNSIGNED NOT NULL, sess_time INT UNSIGNED NOT NULL, INDEX sess_lifetime_idx (sess_lifetime), PRIMARY KEY (sess_id)) ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE identity_user_session');
        $this->addSql('DROP TABLE http_session');
    }
}
