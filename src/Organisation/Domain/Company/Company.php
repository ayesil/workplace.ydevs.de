<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Company;

use App\Organisation\Domain\Address;
use App\Organisation\Domain\Event\CompanySettingsUpdated;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** Company data of a tenant (S03-B01); exactly one per tenant. */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_company')]
#[ORM\UniqueConstraint(name: 'uniq_organisation_company_tenant', columns: ['tenant_id'])]
class Company implements TenantOwned, RecordsEvents
{
    use EventRecording;

    public const array LOCALES = ['de', 'en'];

    public const int DEFAULT_ANONYMISE_AFTER_MONTHS = 6;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Embedded(class: Address::class)]
    private Address $address;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $vatId = null;

    #[ORM\Column(length: 5)]
    private string $defaultLocale = 'de';

    #[ORM\Column(length: 64)]
    private string $timezone = 'Europe/Berlin';

    /** Retention after deactivation before the anonymisation job runs (S03-B16, decision of 2026-12-18). */
    #[ORM\Column(type: 'smallint', options: ['default' => 6])]
    private int $anonymiseAfterMonths = self::DEFAULT_ANONYMISE_AFTER_MONTHS;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id,
        TenantId $tenant,
        #[ORM\Column(length: 160)]
        private string $legalName,
        #[ORM\Column]
        private DateTimeImmutable $updatedAt,
    ) {
        $this->tenantId = $tenant->uuid();
        $this->address = new Address();
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function legalName(): string
    {
        return $this->legalName;
    }

    public function address(): Address
    {
        return $this->address;
    }

    public function vatId(): ?string
    {
        return $this->vatId;
    }

    public function defaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function timezone(): string
    {
        return $this->timezone;
    }

    public function anonymiseAfterMonths(): int
    {
        return $this->anonymiseAfterMonths;
    }

    public function updatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @param list<string> $changed field names, for the audit log and the event
     */
    public function change(string $legalName, Address $address, ?string $vatId, string $defaultLocale, string $timezone, int $anonymiseAfterMonths, DateTimeImmutable $now, array $changed): void
    {
        $this->anonymiseAfterMonths = $anonymiseAfterMonths;
        $this->legalName = $legalName;
        $this->address = $address;
        $this->vatId = $vatId;
        $this->defaultLocale = $defaultLocale;
        $this->timezone = $timezone;
        $this->updatedAt = $now;
        if ([] !== $changed) {
            $this->recordThat(new CompanySettingsUpdated($this->tenantId(), $changed, $now));
        }
    }
}
