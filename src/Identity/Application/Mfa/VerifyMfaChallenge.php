<?php

declare(strict_types=1);

namespace App\Identity\Application\Mfa;

use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Identity\Domain\Mfa\Totp;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Shared\Application\Transaction\TransactionRunner;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * `POST /api/v1/auth/mfa/verify` (S01-B20): a TOTP code (current step ±1, no
 * reuse) or an unused recovery code. Five wrong codes end the session.
 */
final readonly class VerifyMfaChallenge
{
    public const int MAX_ATTEMPTS = 5;

    public function __construct(
        private MfaTotpRepository $totps,
        private UserSessionRepository $sessions,
        private RecoveryCodes $recoveryCodes,
        private MfaCrypto $crypto,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws MfaProblem
     */
    public function __invoke(SessionPrincipal $principal, #[SensitiveParameter] string $code): void
    {
        // The failure counter must be committed, so the outcome leaves the
        // transaction as a value and the exception is thrown afterwards.
        $outcome = $this->transactions->run(function () use ($principal, $code): string {
            $session = $this->sessions->find($principal->sessionId);
            $totp = $this->totps->findForUser($principal->userId);
            if (!$session instanceof UserSession || $session->isEnded() || !$totp instanceof MfaTotp || !$totp->isConfirmed()) {
                return 'exceeded';
            }

            $now = $this->clock->now();
            $code = trim($code);
            $step = Totp::verify($this->crypto->decryptSecret($totp->encryptedSecret(), $principal->userId), $code, $now->getTimestamp(), $totp->lastUsedStep());
            if (null !== $step) {
                $totp->useStep($step);
                $session->passMfa();

                return 'accepted';
            }

            if ($this->recoveryCodes->redeem($principal->userId, $code, $now)) {
                $session->passMfa();

                return 'accepted';
            }

            $session->recordMfaFailure(self::MAX_ATTEMPTS, $now);

            return $session->isEnded() ? 'exceeded' : 'invalid';
        });

        match ($outcome) {
            'accepted' => null,
            'exceeded' => throw MfaProblem::attemptsExceeded(),
            default => throw MfaProblem::invalidCode(),
        };
    }
}
