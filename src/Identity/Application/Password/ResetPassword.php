<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use App\Identity\Application\Api\MembershipGate;
use App\Identity\Application\Api\SecurityPolicyProvider;
use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Domain\Event\PasswordChanged;
use App\Identity\Domain\Password\PasswordResetToken;
use App\Identity\Domain\Password\PasswordResetTokenRepository;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Identity\Domain\UserStatus;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditActor;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * `POST /api/v1/auth/password/reset` (S01-B17): sets the new password, uses the
 * link up, cancels other links and ends every session of the account in every
 * tenant. `PasswordChanged` goes to the outbox for the audit log (S01-B32).
 */
final readonly class ResetPassword
{
    public const string TOKEN_INVALID = 'validation.reset_token.invalid';

    public function __construct(
        private PasswordResetTokenRepository $tokens,
        private UserRepository $users,
        private UserSessionRepository $sessions,
        private MembershipGate $memberships,
        private SecurityPolicyProvider $policies,
        private PasswordPolicy $passwordPolicy,
        private PasswordHasher $hasher,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * @throws InvalidPasswordReset
     */
    public function __invoke(#[SensitiveParameter] string $token, #[SensitiveParameter] string $newPassword): void
    {
        $now = $this->clock->now();
        $reset = $this->tokens->findByHash(PasswordResetToken::hash($token));
        $user = $reset instanceof PasswordResetToken && $reset->isUsable($now) ? $this->users->find($reset->userId()) : null;
        if (!$reset instanceof PasswordResetToken || !$user instanceof User || UserStatus::Active !== $user->status()) {
            throw new InvalidPasswordReset(['token' => self::TOKEN_INVALID]);
        }

        $violations = $this->passwordPolicy->violations($newPassword, $this->breachCheckRequired($user));
        if ([] !== $violations) {
            throw new InvalidPasswordReset(['password' => $violations[0]->value]);
        }

        $this->transactions->run(function () use ($reset, $user, $newPassword, $now): void {
            $reset->consume($now);
            foreach ($this->tokens->usableForUser($user->id(), $now) as $other) {
                $other->consume($now);
            }

            $user->changePassword($this->hasher->hash($newPassword), new PasswordChanged($user->id(), PasswordChanged::VIA_RESET, $now));
            // Accounts are platform-scoped and a reset is anonymous: platform chain.
            $this->audit->record(AuditAction::PasswordReset, subjectType: 'User', subjectId: $user->id()->toString(), chain: AuditLog::PLATFORM, actor: AuditActor::anonymous());

            $this->tenantContext->runAsPlatform('Password reset: end the sessions of the account in every tenant', function () use ($user, $now): void {
                foreach ($this->sessions->openForUser($user->id()) as $session) {
                    $session->end(SessionEndReason::PasswordChanged, $now);
                }
            });
        });
    }

    /** The check runs unless every tenant of the account has switched it off. */
    private function breachCheckRequired(User $user): bool
    {
        $tenants = $this->memberships->activeTenants($user->id());
        if ([] === $tenants) {
            return true;
        }

        return array_any($tenants, fn ($tenant): bool => $this->policies->forTenant($tenant)->breachedPasswordCheck);
    }
}
