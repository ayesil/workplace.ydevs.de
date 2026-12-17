<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217002414 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'TOTP MFA, recovery codes and MFA/re-authentication state of sessions (S01-B19, S01-B20, S01-B22).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE identity_mfa_totp (id BINARY(16) NOT NULL, user_id BINARY(16) NOT NULL, confirmed_at DATETIME DEFAULT NULL, last_used_step BIGINT DEFAULT NULL, encrypted_secret LONGTEXT NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_identity_mfa_totp_user (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE identity_recovery_code (id BINARY(16) NOT NULL, user_id BINARY(16) NOT NULL, used_at DATETIME DEFAULT NULL, code_hash VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, INDEX idx_identity_recovery_code_user (user_id), UNIQUE INDEX uniq_identity_recovery_code_hash (code_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE identity_user_session ADD mfa_failed_attempts SMALLINT UNSIGNED NOT NULL, ADD reauthenticated_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE identity_mfa_totp');
        $this->addSql('DROP TABLE identity_recovery_code');
        $this->addSql('ALTER TABLE identity_user_session DROP mfa_failed_attempts, DROP reauthenticated_at');
    }
}
