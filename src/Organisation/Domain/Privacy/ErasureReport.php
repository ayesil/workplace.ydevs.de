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

/** Proof that a person's data was erased (S03-B19); kept 3 years (spec §9). */
#[ORM\Entity(readOnly: true)]
#[ORM\Table(name: 'organisation_erasure_report')]
#[ORM\Index(name: 'idx_organisation_erasure_report_time', columns: ['tenant_id', 'executed_at'])]
#[PrivacyExemption(export: 'written after the erasure; holds the membership ID only', erasure: 'proof of the erasure, kept 3 years (Art. 5(2) GDPR)')]
class ErasureReport implements TenantOwned
{
    public const int RETENTION_YEARS = 3;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    /**
     * @param array<string, int> $counts rows per section
     */
    public function __construct(
        Uuid $id,
        TenantId $tenant,
        #[ORM\Column(type: 'uuid')]
        #[PersonalData(category: PersonalDataCategory::Identity, retention: '3 years (proof of erasure)')]
        private Uuid $subjectMembershipId,
        #[ORM\Column(type: 'uuid', nullable: true)]
        private ?Uuid $requestedBy,
        #[ORM\Column(name: 'erasure_trigger', length: 20, enumType: ErasureTrigger::class)]
        private ErasureTrigger $trigger,
        #[ORM\Column(length: 500)]
        private string $reason,
        #[ORM\Column(type: 'json')]
        private array $counts,
        #[ORM\Column]
        private DateTimeImmutable $executedAt,
    ) {
        $this->id = $id;
        $this->tenantId = $tenant->uuid();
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

    public function requestedBy(): ?Uuid
    {
        return $this->requestedBy;
    }

    public function trigger(): ErasureTrigger
    {
        return $this->trigger;
    }

    public function reason(): string
    {
        return $this->reason;
    }

    /**
     * @return array<string, int>
     */
    public function counts(): array
    {
        return $this->counts;
    }

    public function executedAt(): DateTimeImmutable
    {
        return $this->executedAt;
    }
}
