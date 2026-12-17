<?php

declare(strict_types=1);

namespace App\Identity\Application\Session;

use App\Identity\Application\Api\SessionPrincipal;
use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Application\Mfa\MfaProblem;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Identity\Domain\UserRepository;
use App\Shared\Application\Transaction\TransactionRunner;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * Sensitive actions need the password again within the last 10 minutes
 * (S01-B22): disabling MFA, new recovery codes, and later password change and
 * security-policy changes.
 */
final readonly class Reauthentication
{
    public const int VALID_SECONDS = 600;

    public function __construct(
        private UserSessionRepository $sessions,
        private UserRepository $users,
        private PasswordHasher $hasher,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
    ) {
    }

    public function confirm(SessionPrincipal $principal, #[SensitiveParameter] string $password): bool
    {
        $hash = $this->users->find($principal->userId)?->passwordHash();
        if (null === $hash) {
            $this->hasher->hash($password);

            return false;
        }

        if (!$this->hasher->verify($hash, $password)) {
            return false;
        }

        $this->transactions->run(function () use ($principal): void {
            $session = $this->sessions->find($principal->sessionId);
            if ($session instanceof UserSession) {
                $session->reauthenticate($this->clock->now());
            }
        });

        return true;
    }

    /**
     * @throws MfaProblem
     */
    public function require(SessionPrincipal $principal): void
    {
        $session = $this->sessions->find($principal->sessionId);
        if (!$session instanceof UserSession || !$session->isReauthenticatedWithin(self::VALID_SECONDS, $this->clock->now())) {
            throw MfaProblem::reauthenticationRequired();
        }
    }
}
