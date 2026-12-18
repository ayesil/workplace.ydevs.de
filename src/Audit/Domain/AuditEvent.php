<?php

declare(strict_types=1);

namespace App\Audit\Domain;

use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Privacy\PrivacyExemption;
use App\Shared\Domain\Tenancy\PlatformScoped;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * One audit entry (S01-B29). `DbalAuditLog` inserts rows with DBAL; the
 * mapping is read-only and database triggers reject UPDATE and DELETE.
 * Tenant chains and the platform chain share the table, so it is platform
 * scoped: every read names its chain explicitly.
 */
#[PrivacyExemption(erasure: 'kept 2 years as proof of administrative actions (Art. 5(2) GDPR); holds IDs and allow-listed metadata only')]
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'audit_event')]
#[ORM\UniqueConstraint(name: 'uniq_audit_event_sequence', columns: ['chain', 'sequence'])]
#[ORM\Index(name: 'idx_audit_event_tenant_time', columns: ['tenant_id', 'occurred_at'])]
#[PlatformScoped(reason: 'Holds the tenant chains and the platform chain; reads always name the chain.')]
class AuditEvent
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        #[ORM\Column(length: 36)]
        private string $chain,
        #[ORM\Column(type: 'uuid', nullable: true)]
        private ?Uuid $tenantId,
        #[ORM\Column(type: 'bigint', options: ['unsigned' => true])]
        private int $sequence,
        #[ORM\Column]
        private DateTimeImmutable $occurredAt,
        #[ORM\Column(length: 20)]
        private string $actorType,
        #[ORM\Column(type: 'uuid', nullable: true)]
        #[PersonalData(category: PersonalDataCategory::SecurityLog, retention: '2 years (audit retention)')]
        private ?Uuid $actorUserId,
        #[ORM\Column(type: 'uuid', nullable: true)]
        #[PersonalData(category: PersonalDataCategory::SecurityLog, retention: '2 years (audit retention)')]
        private ?Uuid $actorMembershipId,
        #[ORM\Column(length: 60)]
        private string $action,
        #[ORM\Column(length: 40, nullable: true)]
        private ?string $subjectType,
        #[ORM\Column(length: 64, nullable: true)]
        private ?string $subjectId,
        #[ORM\Column(type: 'json')]
        #[PersonalData(category: PersonalDataCategory::SecurityLog, retention: '2 years (audit retention); allowlisted keys only')]
        private array $metadata,
        #[ORM\Column(length: 64)]
        private string $prevHash,
        #[ORM\Column(length: 64)]
        private string $hash = '',
    ) {
        $this->occurredAt = $occurredAt->setTimezone(new DateTimeZone('UTC'));
        if ('' === $this->hash) {
            $this->hash = AuditHash::compute($prevHash, $this->hashedFields());
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        $metadata = json_decode(AuditRow::string($row, 'metadata'), true, 16, \JSON_THROW_ON_ERROR);

        return new self(
            Uuid::fromBinary(AuditRow::string($row, 'id')),
            AuditRow::string($row, 'chain'),
            self::uuid($row, 'tenant_id'),
            AuditRow::int($row, 'sequence'),
            new DateTimeImmutable(AuditRow::string($row, 'occurred_at'), new DateTimeZone('UTC')),
            AuditRow::string($row, 'actor_type'),
            self::uuid($row, 'actor_user_id'),
            self::uuid($row, 'actor_membership_id'),
            AuditRow::string($row, 'action'),
            AuditRow::nullableString($row, 'subject_type'),
            AuditRow::nullableString($row, 'subject_id'),
            \is_array($metadata) ? array_filter($metadata, \is_string(...), \ARRAY_FILTER_USE_KEY) : [],
            AuditRow::string($row, 'prev_hash'),
            AuditRow::string($row, 'hash'),
        );
    }

    /** The hash the stored content should have, recomputed from the fields. */
    public function expectedHash(): string
    {
        return AuditHash::compute($this->prevHash, $this->hashedFields());
    }

    /**
     * @return array<string, mixed>
     */
    public function toRow(): array
    {
        return [
            'id' => $this->id->toBinary(),
            'chain' => $this->chain,
            'tenant_id' => $this->tenantId?->toBinary(),
            'sequence' => $this->sequence,
            'occurred_at' => $this->occurredAt->format('Y-m-d H:i:s'),
            'actor_type' => $this->actorType,
            'actor_user_id' => $this->actorUserId?->toBinary(),
            'actor_membership_id' => $this->actorMembershipId?->toBinary(),
            'action' => $this->action,
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
            'metadata' => AuditHash::canonicalJson($this->metadata),
            'prev_hash' => $this->prevHash,
            'hash' => $this->hash,
        ];
    }

    public function chain(): string
    {
        return $this->chain;
    }

    public function sequence(): int
    {
        return $this->sequence;
    }

    public function prevHash(): string
    {
        return $this->prevHash;
    }

    public function hash(): string
    {
        return $this->hash;
    }

    /**
     * @return array<string, mixed>
     */
    private function hashedFields(): array
    {
        return [
            'chain' => $this->chain,
            'sequence' => $this->sequence,
            'occurredAt' => $this->occurredAt->format('Y-m-d\TH:i:s\Z'),
            'actorType' => $this->actorType,
            'actorUserId' => $this->actorUserId?->toRfc4122(),
            'actorMembershipId' => $this->actorMembershipId?->toRfc4122(),
            'action' => $this->action,
            'subjectType' => $this->subjectType,
            'subjectId' => $this->subjectId,
            'metadata' => $this->metadata,
            'tenantId' => $this->tenantId?->toRfc4122(),
            'id' => $this->id->toRfc4122(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function uuid(array $row, string $key): ?Uuid
    {
        $value = AuditRow::nullableString($row, $key);

        return null === $value ? null : Uuid::fromBinary($value);
    }
}
