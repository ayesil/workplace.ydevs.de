<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Application\Session\Reauthentication;
use App\Identity\Domain\Event\PasswordChanged;
use App\Identity\Domain\Session\SessionEndReason;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use DateTimeImmutable;
use LogicException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * `POST /api/v1/me/password` (S01-B22): needs a recent re-authentication,
 * follows the password policy and ends every other session of the account in
 * every tenant; the current session stays.
 */
final readonly class ChangePassword
{
    public function __construct(
        private UserRepository $users,
        private UserSessionRepository $sessions,
        private Reauthentication $reauthentication,
        private BreachCheckRequirement $breachCheck,
        private PasswordPolicy $passwordPolicy,
        private PasswordHasher $hasher,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private AuditLog $audit,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws InvalidPasswordReset with the field `password` when the policy rejects it
     */
    public function __invoke(SessionPrincipal $principal, #[SensitiveParameter] string $newPassword): void
    {
        // The start password was just entered at sign-in; it counts as re-authentication.
        if (!$principal->passwordChangeRequired) {
            $this->reauthentication->require($principal);
        }
        $user = $this->users->find($principal->userId) ?? throw new LogicException('The signed-in account does not exist.');

        if ($user->hasStartPassword() && null !== $user->passwordHash() && $this->hasher->verify($user->passwordHash(), $newPassword)) {
            throw new InvalidPasswordReset(['password' => 'validation.password.same_as_start']);
        }
        $violations = $this->passwordPolicy->violations($newPassword, $this->breachCheck->isRequiredFor($user->id()));
        if ([] !== $violations) {
            throw new InvalidPasswordReset(['password' => $violations[0]->value]);
        }

        $this->transactions->run(function () use ($user, $principal, $newPassword): void {
            $now = $this->clock->now();
            $user->changePassword($this->hasher->hash($newPassword), new PasswordChanged($user->id(), PasswordChanged::VIA_CHANGE, $now));
            $this->endOtherSessions($user, $principal, $now);
            $this->audit->record(AuditAction::PasswordChanged, subjectType: 'User', subjectId: $user->id()->toString());
        });
    }

    private function endOtherSessions(User $user, SessionPrincipal $principal, DateTimeImmutable $now): void
    {
        $this->tenantContext->runAsPlatform('Password change: end the other sessions of the account in every tenant', function () use ($user, $principal, $now): void {
            foreach ($this->sessions->openForUser($user->id()) as $session) {
                if (!$session->id()->equals($principal->sessionId)) {
                    $session->end(SessionEndReason::PasswordChanged, $now);
                }
            }
        });
    }
}
