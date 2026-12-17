<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\UserId;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/**
 * The only entry point other modules use to work with accounts (module-map §3).
 * It returns IDs, never User entities.
 */
final readonly class IdentityFacade
{
    public function __construct(
        private UserRepository $users,
        private IdGenerator $ids,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Returns the account for $email, creating it without a password if it does
     * not exist yet. The caller must run inside a transaction.
     */
    public function findOrCreateAccount(string $email, string $displayName, string $locale): UserId
    {
        $address = EmailAddress::fromString($email);
        $existing = $this->users->findByEmail($address);
        if ($existing instanceof User) {
            return $existing->id();
        }

        $user = new User(UserId::fromUuid($this->ids->generate()), $address, $displayName, $locale, $this->clock->now());
        $this->users->add($user);

        return $user->id();
    }

    public function accountIdByEmail(string $email): ?UserId
    {
        try {
            return $this->users->findByEmail(EmailAddress::fromString($email))?->id();
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function accountSummary(UserId $id): ?AccountSummary
    {
        $user = $this->users->find($id);
        if (!$user instanceof User) {
            return null;
        }

        return new AccountSummary($user->id(), $user->displayName(), $user->email()?->value, $user->locale());
    }
}
