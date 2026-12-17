<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Mfa\Base32;
use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Identity\Domain\Mfa\Totp;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use LogicException;
use Psr\Clock\ClockInterface;

/**
 * Enrolment, confirmation and removal of the TOTP authenticator, and new
 * recovery codes (S01-B19, S01-B20). Disabling and new codes need a recent
 * re-authentication (S01-B22), checked by the caller.
 */
final readonly class ManageTotp
{
    public const string ISSUER = 'Workplace';

    public function __construct(
        private MfaTotpRepository $totps,
        private UserRepository $users,
        private UserSessionRepository $sessions,
        private RecoveryCodes $recoveryCodes,
        private MfaCrypto $crypto,
        private QrCodeRenderer $qrCodes,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * Starts an enrolment with a new secret. An unconfirmed enrolment is
     * replaced; an active authenticator must be disabled first.
     *
     * @throws MfaProblem
     */
    public function start(SessionPrincipal $principal): TotpEnrolment
    {
        $user = $this->users->find($principal->userId) ?? throw new LogicException('The signed-in account does not exist.');

        $secret = random_bytes(20);
        $this->transactions->run(function () use ($principal, $secret): void {
            $existing = $this->totps->findForUser($principal->userId);
            if ($existing instanceof MfaTotp && $existing->isConfirmed()) {
                throw MfaProblem::alreadyEnabled();
            }

            if ($existing instanceof MfaTotp) {
                $this->totps->remove($existing);
            }

            $this->totps->add(new MfaTotp($this->ids->generate(), $principal->userId, $this->crypto->encryptSecret($secret, $principal->userId), $this->clock->now()));
        });

        $uri = Totp::provisioningUri(self::ISSUER, $this->accountLabel($user), $secret);

        return new TotpEnrolment(trim(chunk_split(Base32::encode($secret), 4, ' ')), $uri, $this->qrCodes->svgDataUri($uri));
    }

    /**
     * Activates the authenticator with a first valid code and returns the
     * recovery codes, shown once. The current session counts as MFA-verified.
     *
     * @return list<string>
     *
     * @throws MfaProblem
     */
    public function confirm(SessionPrincipal $principal, string $code): array
    {
        return $this->transactions->run(function () use ($principal, $code): array {
            $totp = $this->totps->findForUser($principal->userId);
            if (!$totp instanceof MfaTotp || $totp->isConfirmed()) {
                throw MfaProblem::noPendingEnrolment();
            }

            $now = $this->clock->now();
            $step = Totp::verify($this->crypto->decryptSecret($totp->encryptedSecret(), $principal->userId), trim($code), $now->getTimestamp(), $totp->lastUsedStep());
            if (null === $step) {
                throw MfaProblem::invalidCode();
            }

            $totp->confirm($step, $now);
            $this->audit->record(AuditAction::MfaEnabled, subjectType: 'User', subjectId: $principal->userId->toString());
            $session = $this->sessions->find($principal->sessionId);
            if ($session instanceof UserSession) {
                $session->passMfa();
            }

            return $this->recoveryCodes->issue($principal->userId, $now);
        });
    }

    /**
     * @throws MfaProblem
     */
    public function disable(SessionPrincipal $principal): void
    {
        $this->transactions->run(function () use ($principal): void {
            $totp = $this->totps->findForUser($principal->userId);
            if (!$totp instanceof MfaTotp || !$totp->isConfirmed()) {
                throw MfaProblem::notEnabled();
            }

            $totp->recordDisabled($this->clock->now());
            $this->audit->record(AuditAction::MfaDisabled, subjectType: 'User', subjectId: $principal->userId->toString());
            $this->totps->remove($totp);
            $this->recoveryCodes->removeAll($principal->userId);
        });
    }

    /**
     * @return list<string>
     *
     * @throws MfaProblem
     */
    public function regenerateRecoveryCodes(SessionPrincipal $principal): array
    {
        return $this->transactions->run(function () use ($principal): array {
            $totp = $this->totps->findForUser($principal->userId);
            if (!$totp instanceof MfaTotp || !$totp->isConfirmed()) {
                throw MfaProblem::notEnabled();
            }

            $now = $this->clock->now();
            $totp->recordRecoveryCodesRegenerated($now);
            $this->audit->record(AuditAction::RecoveryCodesRegenerated, subjectType: 'User', subjectId: $principal->userId->toString());

            return $this->recoveryCodes->issue($principal->userId, $now);
        });
    }

    /**
     * @return array{enabled: bool, recoveryCodesLeft: int}
     */
    public function status(SessionPrincipal $principal): array
    {
        $totp = $this->totps->findForUser($principal->userId);
        $enabled = $totp instanceof MfaTotp && $totp->isConfirmed();

        return ['enabled' => $enabled, 'recoveryCodesLeft' => $enabled ? $this->recoveryCodes->remaining($principal->userId) : 0];
    }

    private function accountLabel(User $user): string
    {
        return $user->email()->value ?? $user->displayName();
    }
}
