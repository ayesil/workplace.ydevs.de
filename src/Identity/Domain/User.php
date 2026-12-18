<?php

declare(strict_types=1);

namespace App\Identity\Domain;

use App\Identity\Domain\Event\PasswordChanged;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\PlatformScoped;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Uid\Uuid;

/**
 * A person's account. One account can hold memberships in several tenants, so
 * the account itself belongs to the platform (S01-B11). The e-mail address is
 * optional: frontline accounts sign in with a personnel number (Step 03).
 */
#[ORM\Entity]
#[ORM\Table(name: 'identity_user')]
#[ORM\UniqueConstraint(name: 'uniq_identity_user_email', columns: ['email'])]
#[PlatformScoped(reason: 'One account can belong to several tenants.')]
class User implements RecordsEvents
{
    use EventRecording;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(length: EmailAddress::MAX_LENGTH, nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Contact, retention: 'until the account is deleted')]
    private ?string $email;

    #[ORM\Column(length: 120)]
    #[PersonalData(category: PersonalDataCategory::Identity, retention: 'until the account is deleted')]
    private string $displayName;

    #[ORM\Column(nullable: true)]
    #[PersonalData(category: PersonalDataCategory::Credentials, retention: 'until changed or the account is deleted; never returned by the API')]
    private ?string $passwordHash = null;

    #[ORM\Column(length: 20, enumType: UserStatus::class)]
    private UserStatus $status = UserStatus::Active;

    /** The product owner's account for break-glass access (S01-B34); set by console only. */
    #[ORM\Column(options: ['default' => false])]
    private bool $platformOperator = false;

    /**
     * A start password set by an admin or HR (S03-B09): it works once, until
     * the expiry, and must be replaced at the first sign-in.
     */
    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $startPasswordExpiresAt = null;

    public function __construct(UserId $id, ?EmailAddress $email, string $displayName, #[ORM\Column(length: 10)]
        private string $locale, #[ORM\Column]
        private DateTimeImmutable $createdAt)
    {
        $displayName = trim($displayName);
        if ('' === $displayName || mb_strlen($displayName) > 120) {
            throw new InvalidArgumentException('The display name must have 1 to 120 characters.');
        }

        $this->id = $id->uuid();
        $this->email = $email?->value;
        $this->displayName = $displayName;
    }

    public function id(): UserId
    {
        return UserId::fromUuid($this->id);
    }

    public function email(): ?EmailAddress
    {
        return null === $this->email ? null : EmailAddress::fromString($this->email);
    }

    public function displayName(): string
    {
        return $this->displayName;
    }

    public function locale(): string
    {
        return $this->locale;
    }

    public function status(): UserStatus
    {
        return $this->status;
    }

    public function passwordHash(): ?string
    {
        return $this->passwordHash;
    }

    public function hasPassword(): bool
    {
        return null !== $this->passwordHash;
    }

    public function hasStartPassword(): bool
    {
        return $this->startPasswordExpiresAt instanceof DateTimeImmutable;
    }

    public function isStartPasswordExpired(DateTimeImmutable $now): bool
    {
        return $this->startPasswordExpiresAt instanceof DateTimeImmutable && $this->startPasswordExpiresAt <= $now;
    }

    public function setStartPassword(string $hash, DateTimeImmutable $expiresAt, PasswordChanged $event): void
    {
        $this->passwordHash = $hash;
        $this->startPasswordExpiresAt = $expiresAt;
        $this->recordThat($event);
    }

    /** Keeps the password but stores a new hash, for example after an algorithm upgrade. */
    public function changePasswordHash(string $hash): void
    {
        $this->passwordHash = $hash;
    }

    public function changePassword(string $hash, PasswordChanged $event): void
    {
        $this->passwordHash = $hash;
        $this->startPasswordExpiresAt = null;
        $this->recordThat($event);
    }

    public function isPlatformOperator(): bool
    {
        return $this->platformOperator;
    }

    public function setPlatformOperator(bool $operator): void
    {
        $this->platformOperator = $operator;
    }

    public function disable(): void
    {
        $this->status = UserStatus::Disabled;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
