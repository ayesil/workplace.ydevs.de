<?php

declare(strict_types=1);

namespace App\Identity\Application\Password;

use App\Identity\Application\Api\ActiveMembership;
use App\Identity\Application\Api\MembershipGate;
use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\Password\PasswordResetToken;
use App\Identity\Domain\Password\PasswordResetTokenRepository;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Identity\Domain\UserStatus;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/**
 * `POST /api/v1/auth/password/forgot` (S01-B17). The caller always answers
 * 202, so the response never tells whether the address has an account. A new
 * link cancels older ones.
 */
final readonly class RequestPasswordReset
{
    public function __construct(
        private UserRepository $users,
        private MembershipGate $memberships,
        private PasswordResetTokenRepository $tokens,
        private PasswordResetMailer $mailer,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(string $email): void
    {
        try {
            $address = EmailAddress::fromString($email);
        } catch (InvalidArgumentException) {
            return;
        }

        $user = $this->users->findByEmail($address);
        if (!$user instanceof User || UserStatus::Active !== $user->status() || !$this->memberships->activeMembership($user->id(), null) instanceof ActiveMembership) {
            return;
        }

        $this->transactions->run(function () use ($user): void {
            $now = $this->clock->now();
            foreach ($this->tokens->usableForUser($user->id(), $now) as $older) {
                $older->consume($now);
            }

            $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $reset = new PasswordResetToken($this->ids->generate(), $user->id(), PasswordResetToken::hash($token), $now);
            $this->tokens->add($reset);
            $this->mailer->send($user, $token, $reset->expiresAt());
        });
    }
}
