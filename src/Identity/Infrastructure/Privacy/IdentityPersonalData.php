<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Privacy;

use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\RecoveryCode;
use App\Identity\Domain\Password\PasswordResetToken;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\User;
use App\Shared\Application\Privacy\DataSubject;
use App\Shared\Application\Privacy\PersonalDataEraser;
use App\Shared\Application\Privacy\PersonalDataExporter;
use Doctrine\DBAL\Connection;

/**
 * The account and its sessions in the tenant (S03-B18, B19). The account is
 * shared between companies, so erasure deletes it only with the last
 * membership, and never for platform operators.
 */
final readonly class IdentityPersonalData implements PersonalDataExporter, PersonalDataEraser
{
    public function __construct(private Connection $connection)
    {
    }

    public function section(): string
    {
        return 'account';
    }

    public function order(): int
    {
        return 90;
    }

    public function covers(): array
    {
        return [User::class, UserSession::class, MfaTotp::class, RecoveryCode::class, PasswordResetToken::class];
    }

    public function export(DataSubject $subject): array
    {
        $user = $subject->user->uuid()->toBinary();
        $account = $this->connection->fetchAssociative('SELECT display_name, email, locale, created_at FROM identity_user WHERE id = ?', [$user]);
        $mfa = false !== $this->connection->fetchOne('SELECT 1 FROM identity_mfa_totp WHERE user_id = ? AND confirmed_at IS NOT NULL', [$user]);
        $sessions = $this->connection->fetchAllAssociative(
            'SELECT created_at, last_seen_at, ended_at, end_reason, user_agent_family, ip_prefix FROM identity_user_session WHERE tenant_id = ? AND user_id = ? ORDER BY created_at',
            [$subject->tenant->uuid()->toBinary(), $user],
        );

        return ['account' => false === $account ? null : $account + ['mfaEnabled' => $mfa], 'sessions' => $sessions];
    }

    public function erase(DataSubject $subject): int
    {
        $user = $subject->user->uuid()->toBinary();
        $count = $this->run('DELETE FROM identity_user_session WHERE tenant_id = ? AND user_id = ?', [$subject->tenant->uuid()->toBinary(), $user]);
        if (!$subject->lastMembership || false !== $this->connection->fetchOne('SELECT 1 FROM identity_user WHERE id = ? AND platform_operator = 1', [$user])) {
            return $count;
        }

        foreach (['identity_user_session', 'identity_mfa_totp', 'identity_recovery_code', 'identity_password_reset_token'] as $table) {
            $count += $this->run(\sprintf('DELETE FROM %s WHERE user_id = ?', $table), [$user]);
        }

        return $count + $this->run('DELETE FROM identity_user WHERE id = ?', [$user]);
    }

    /**
     * @param list<mixed> $params
     */
    private function run(string $sql, array $params): int
    {
        return (int) $this->connection->executeStatement($sql, $params);
    }
}
