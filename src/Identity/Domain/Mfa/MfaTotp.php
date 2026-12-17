<?php

declare(strict_types=1);

namespace App\Identity\Domain\Mfa;

use App\Identity\Domain\Event\MfaDisabled;
use App\Identity\Domain\Event\MfaEnabled;
use App\Identity\Domain\Event\RecoveryCodesRegenerated;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Tenancy\PlatformScoped;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * The TOTP authenticator of an account (S01-B19). The secret is stored
 * encrypted; it becomes active only after the first valid code.
 */
#[ORM\Entity]
#[ORM\Table(name: 'identity_mfa_totp')]
#[ORM\UniqueConstraint(name: 'uniq_identity_mfa_totp_user', columns: ['user_id'])]
#[PlatformScoped(reason: 'MFA belongs to the account, which can sign in to several tenants.')]
class MfaTotp implements RecordsEvents
{
    use EventRecording;

    #[ORM\Column(type: 'uuid')]
    private Uuid $userId;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $confirmedAt = null;

    #[ORM\Column(type: 'bigint', nullable: true)]
    private ?int $lastUsedStep = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        UserId $user,
        #[ORM\Column(type: 'text')]
        #[PersonalData(category: PersonalDataCategory::Credentials, retention: 'until MFA is disabled or the account is deleted; never returned by the API')]
        private string $encryptedSecret,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->userId = $user->uuid();
    }

    public function userId(): UserId
    {
        return UserId::fromUuid($this->userId);
    }

    public function encryptedSecret(): string
    {
        return $this->encryptedSecret;
    }

    /** Key rotation: the same secret, encrypted with the current key. */
    public function replaceEncryptedSecret(string $encryptedSecret): void
    {
        $this->encryptedSecret = $encryptedSecret;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmedAt instanceof DateTimeImmutable;
    }

    public function lastUsedStep(): ?int
    {
        return $this->lastUsedStep;
    }

    /** Remembers the step of an accepted code, so the same code is rejected next time. */
    public function useStep(int $step): void
    {
        $this->lastUsedStep = $step;
    }

    public function confirm(int $step, DateTimeImmutable $now): void
    {
        $this->useStep($step);
        if (!$this->confirmedAt instanceof DateTimeImmutable) {
            $this->confirmedAt = $now;
            $this->recordThat(new MfaEnabled($this->userId(), $now));
        }
    }

    public function recordRecoveryCodesRegenerated(DateTimeImmutable $now): void
    {
        $this->recordThat(new RecoveryCodesRegenerated($this->userId(), $now));
    }

    public function recordDisabled(DateTimeImmutable $now): void
    {
        $this->recordThat(new MfaDisabled($this->userId(), $now));
    }
}
