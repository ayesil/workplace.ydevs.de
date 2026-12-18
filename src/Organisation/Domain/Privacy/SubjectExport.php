<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Privacy;

use App\Shared\Domain\Privacy\PersonalData;
use App\Shared\Domain\Privacy\PersonalDataCategory;
use App\Shared\Domain\Privacy\PrivacyExemption;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A data export for one person (S03-B18). The ZIP is stored encrypted until
 * the single download or for at most 7 days; the row goes with the file
 * deadline (S03-S07).
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_subject_export')]
#[ORM\Index(name: 'idx_organisation_subject_export_status', columns: ['tenant_id', 'status'])]
#[PrivacyExemption(export: 'the export itself')]
class SubjectExport implements TenantOwned
{
    public const int KEEP_DAYS = 7;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(length: 20, enumType: ExportStatus::class)]
    private ExportStatus $status = ExportStatus::Queued;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $readyAt = null;

    #[ORM\Column]
    private DateTimeImmutable $expiresAt;

    public function __construct(
        Uuid $id,
        TenantId $tenant,
        #[ORM\Column(type: 'uuid')]
        #[PersonalData(category: PersonalDataCategory::Identity, retention: 'deleted 7 days after the request')]
        private Uuid $subjectMembershipId,
        #[ORM\Column(type: 'uuid')]
        private Uuid $requestedBy,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->id = $id;
        $this->tenantId = $tenant->uuid();
        $this->expiresAt = $createdAt->modify(\sprintf('+%d days', self::KEEP_DAYS));
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function subjectMembershipId(): Uuid
    {
        return $this->subjectMembershipId;
    }

    public function requestedBy(): Uuid
    {
        return $this->requestedBy;
    }

    public function status(): ExportStatus
    {
        return $this->status;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function readyAt(): ?DateTimeImmutable
    {
        return $this->readyAt;
    }

    public function expiresAt(): DateTimeImmutable
    {
        return $this->expiresAt;
    }

    /** Storage path of the encrypted ZIP. */
    public function path(): string
    {
        return 'privacy-exports/'.$this->tenantId->toRfc4122().'/'.$this->id->toRfc4122().'.bin';
    }

    public function markReady(DateTimeImmutable $now): void
    {
        $this->status = ExportStatus::Ready;
        $this->readyAt = $now;
    }

    public function markDownloaded(): void
    {
        $this->status = ExportStatus::Downloaded;
    }
}
