<?php

declare(strict_types=1);

namespace App\Platform\Domain;

use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Privacy\PrivacyExemption;
use App\Shared\Domain\Tenancy\PlatformScoped;
use App\Shared\Domain\Tenancy\TenantId;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use SensitiveParameter;
use Symfony\Component\Uid\Uuid;

/**
 * Time-limited, read-only access of the platform operator to one tenant
 * (S01-B34). The entry token is stored as a hash and works once.
 */
#[PrivacyExemption(export: 'platform operator record, not data of a tenant member', erasure: 'kept 2 years as proof of support access')]
#[ORM\Entity]
#[ORM\Table(name: 'platform_break_glass_grant')]
#[ORM\UniqueConstraint(name: 'uniq_break_glass_entry_token', columns: ['entry_token_hash'])]
#[ORM\Index(name: 'idx_break_glass_open', columns: ['ended_at', 'expires_at'])]
#[PlatformScoped(reason: 'Grants are created by the platform operator, outside any tenant.')]
class BreakGlassGrant
{
    public const int MAX_MINUTES = 60;

    public const int MIN_REASON_LENGTH = 10;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid')]
    #[PersonalData(category: PersonalDataCategory::SecurityLog, retention: '2 years')]
    private Uuid $operatorId;

    #[ORM\Column]
    private DateTimeImmutable $expiresAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $enteredAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $endedAt = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $endReason = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        UserId $operator,
        #[ORM\Column(length: 200)]
        private string $reason,
        #[ORM\Column(length: 60)]
        private string $ticket,
        #[ORM\Column(type: 'smallint')]
        private int $minutes,
        #[ORM\Column(length: 64)]
        private string $entryTokenHash,
        #[ORM\Column]
        private DateTimeImmutable $startedAt,
    ) {
        self::assertValid($reason, $ticket, $minutes);
        $this->reason = trim($reason);
        $this->ticket = trim($ticket);
        $this->tenantId = $tenant->uuid();
        $this->operatorId = $operator->uuid();
        $this->expiresAt = $startedAt->modify(\sprintf('+%d minutes', $minutes));
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function assertValid(string $reason, string $ticket, int $minutes): void
    {
        $reason = trim($reason);
        $ticket = trim($ticket);
        if (mb_strlen($reason) < self::MIN_REASON_LENGTH || mb_strlen($reason) > 200) {
            throw new InvalidArgumentException(\sprintf('The reason needs %d to 200 characters.', self::MIN_REASON_LENGTH));
        }

        if ('' === $ticket || mb_strlen($ticket) > 60) {
            throw new InvalidArgumentException('A ticket reference is required.');
        }

        if ($minutes < 1 || $minutes > self::MAX_MINUTES) {
            throw new InvalidArgumentException(\sprintf('Break-glass lasts 1 to %d minutes.', self::MAX_MINUTES));
        }
    }

    public static function hashToken(#[SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function operatorId(): UserId
    {
        return UserId::fromUuid($this->operatorId);
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public function ticket(): string
    {
        return $this->ticket;
    }

    public function minutes(): int
    {
        return $this->minutes;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isActive(DateTimeImmutable $now): bool
    {
        return !$this->endedAt instanceof DateTimeImmutable && $now < $this->expiresAt;
    }

    public function isEnded(): bool
    {
        return $this->endedAt instanceof DateTimeImmutable;
    }

    /** The entry token works once, while the grant is active. */
    public function enter(DateTimeImmutable $now): bool
    {
        if ($this->enteredAt instanceof DateTimeImmutable || !$this->isActive($now)) {
            return false;
        }

        $this->enteredAt = $now;

        return true;
    }

    public function end(string $reason, DateTimeImmutable $now): bool
    {
        if ($this->endedAt instanceof DateTimeImmutable) {
            return false;
        }

        $this->endedAt = $now < $this->expiresAt ? $now : $this->expiresAt;
        $this->endReason = $reason;

        return true;
    }
}
