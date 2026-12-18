<?php

declare(strict_types=1);

namespace App\Identity\Application\Api;

use App\Identity\Application\Login\PasswordHasher;
use App\Identity\Application\Mfa\MfaProblem;
use App\Identity\Application\Password\PasswordPolicy;
use App\Identity\Application\Session\Reauthentication;
use App\Identity\Domain\EmailAddress;
use App\Identity\Domain\Event\PasswordChanged;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use App\Shared\Domain\Id\IdGenerator;
use App\Shared\Domain\Id\UserId;
use DateTimeImmutable;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use SensitiveParameter;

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
        private PasswordHasher $hasher,
        private PasswordPolicy $passwordPolicy,
        private Reauthentication $reauthentication,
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

    /**
     * Sets a password only when the account has none (demo seed). Returns
     * false when a password exists already.
     */
    public function setInitialPassword(UserId $id, #[SensitiveParameter] string $password): bool
    {
        $user = $this->users->find($id);
        if (!$user instanceof User || $user->hasPassword()) {
            return false;
        }

        $user->changePasswordHash($this->hasher->hash($password));

        return true;
    }

    public function accountIdByEmail(string $email): ?UserId
    {
        try {
            return $this->users->findByEmail(EmailAddress::fromString($email))?->id();
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * The translation key of the first password-policy violation, or null.
     */
    public function passwordViolation(#[SensitiveParameter] string $password, bool $checkBreaches): ?string
    {
        return ($this->passwordPolicy->violations($password, $checkBreaches)[0] ?? null)?->value;
    }

    /**
     * Creates an account with a password (invitation accept, S03-B08). The
     * e-mail address is optional: frontline staff sign in with a personnel
     * number. The caller checks the policy first and runs in a transaction.
     *
     * @throws InvalidArgumentException for an invalid or taken e-mail address
     */
    public function createAccount(?string $email, string $displayName, string $locale, #[SensitiveParameter] string $password): UserId
    {
        $address = null === $email ? null : EmailAddress::fromString($email);
        if ($address instanceof EmailAddress && $this->users->findByEmail($address) instanceof User) {
            throw new InvalidArgumentException('The e-mail address has an account already.');
        }

        $user = new User(UserId::fromUuid($this->ids->generate()), $address, $displayName, $locale, $this->clock->now());
        $user->changePasswordHash($this->hasher->hash($password));
        $this->users->add($user);

        return $user->id();
    }

    /**
     * A random start password for an account without e-mail address (S03-B09):
     * valid once, until $expiresAt, and replaced at the first sign-in. Accounts
     * with an e-mail address reset their password themselves, so another
     * company cannot take them over. Returns null for such accounts.
     */
    public function issueStartPassword(UserId $id, DateTimeImmutable $expiresAt): ?string
    {
        $user = $this->users->find($id);
        if (!$user instanceof User || $user->email() instanceof EmailAddress) {
            return null;
        }

        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $groups = [];
        for ($group = 0; $group < 4; ++$group) {
            $part = '';
            for ($i = 0; $i < 4; ++$i) {
                $part .= $alphabet[random_int(0, \strlen($alphabet) - 1)];
            }
            $groups[] = $part;
        }
        $password = implode('-', $groups);
        $user->setStartPassword($this->hasher->hash($password), $expiresAt, new PasswordChanged($id, PasswordChanged::VIA_START_PASSWORD, $this->clock->now()));

        return $password;
    }

    public function hasPassword(UserId $id): bool
    {
        return true === $this->users->find($id)?->hasPassword();
    }

    /** Whether $password is the password of an existing account; proves ownership when an invitation links it. */
    public function verifyPassword(UserId $id, #[SensitiveParameter] string $password): bool
    {
        $hash = $this->users->find($id)?->passwordHash();

        return null !== $hash && $this->hasher->verify($hash, $password);
    }

    /**
     * One query for many accounts, for member lists.
     *
     * @param list<UserId> $ids
     *
     * @return array<string, AccountSummary> user ID => summary
     */
    public function accountSummaries(array $ids): array
    {
        $result = [];
        foreach ($this->users->findMany($ids) as $user) {
            $result[$user->id()->toString()] = new AccountSummary($user->id(), $user->displayName(), $user->email()?->value, $user->locale());
        }

        return $result;
    }

    /**
     * Sensitive actions of other modules need the password again within 10 minutes (S03-B19).
     *
     * @throws MfaProblem 403 `reauthentication-required`
     */
    public function requireReauthentication(SessionPrincipal $principal): void
    {
        $this->reauthentication->require($principal);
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
