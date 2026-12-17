<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Identity\Application\Mfa\MfaCrypto;
use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\Mfa\MfaTotp;
use App\Identity\Domain\Mfa\MfaTotpRepository;
use App\Identity\Domain\Mfa\Totp;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Identity\Domain\UserStatus;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\UserId;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

/**
 * The platform operator (product owner only, decision 2026-12-16) needs a
 * confirmed TOTP authenticator; break-glass checks a fresh code (S01-B34).
 */
final readonly class PlatformOperators
{
    public function __construct(
        private UserRepository $users,
        private MfaTotpRepository $totps,
        private MfaCrypto $crypto,
        private TransactionRunner $transactions,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function setOperator(string $email, bool $operator): UserId
    {
        return $this->transactions->run(function () use ($email, $operator): UserId {
            $user = $this->users->findByEmail(EmailAddress::fromString($email)) ?? throw new InvalidArgumentException('No account with this e-mail address.');
            if ($operator && !$this->hasMfa($user)) {
                throw new InvalidArgumentException('The account needs a confirmed TOTP authenticator first.');
            }

            $user->setPlatformOperator($operator);

            return $user->id();
        });
    }

    /**
     * Returns the operator's ID when the account is an active platform
     * operator with MFA and $code is a fresh TOTP code; null otherwise.
     */
    public function authenticate(string $email, #[SensitiveParameter] string $code): ?UserId
    {
        try {
            $user = $this->users->findByEmail(EmailAddress::fromString($email));
        } catch (InvalidArgumentException) {
            return null;
        }

        if (!$user instanceof User || !$user->isPlatformOperator() || UserStatus::Active !== $user->status()) {
            return null;
        }

        return $this->transactions->run(function () use ($user, $code): ?UserId {
            $totp = $this->totps->findForUser($user->id());
            if (!$totp instanceof MfaTotp || !$totp->isConfirmed()) {
                return null;
            }

            $step = Totp::verify($this->crypto->decryptSecret($totp->encryptedSecret(), $user->id()), trim($code), $this->clock->now()->getTimestamp(), $totp->lastUsedStep());
            if (null === $step) {
                return null;
            }

            $totp->useStep($step);

            return $user->id();
        });
    }

    public function isActiveOperator(UserId $id): bool
    {
        $user = $this->users->find($id);

        return $user instanceof User && $user->isPlatformOperator() && UserStatus::Active === $user->status() && $this->hasMfa($user);
    }

    private function hasMfa(User $user): bool
    {
        return true === $this->totps->findForUser($user->id())?->isConfirmed();
    }
}
