<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Holiday;

use App\Organisation\Domain\Event\HolidayCalendarChanged;
use App\Organisation\Domain\Location\LocationId;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A day off that the company adds to the statutory holidays (S03-B14), for
 * example 24.12. or a municipal holiday. Without a location it applies to
 * every location.
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_company_day')]
#[ORM\Index(name: 'idx_organisation_company_day_date', columns: ['tenant_id', 'day'])]
class CompanyDay implements TenantOwned, RecordsEvents
{
    use EventRecording;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Column(type: 'uuid', nullable: true)]
    private ?Uuid $locationId;

    public function __construct(
        CompanyDayId $id,
        TenantId $tenant,
        ?LocationId $location,
        #[ORM\Column(type: 'date_immutable')]
        private DateTimeImmutable $day,
        #[ORM\Column(length: 80)]
        private string $name,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
        $this->locationId = $location?->uuid();
        $this->recordThat(new HolidayCalendarChanged($tenant, $location, $day->format('Y-m-d'), $createdAt));
    }

    public function id(): CompanyDayId
    {
        return CompanyDayId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function locationId(): ?LocationId
    {
        return $this->locationId instanceof Uuid ? LocationId::fromUuid($this->locationId) : null;
    }

    public function day(): DateTimeImmutable
    {
        return $this->day;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function remove(DateTimeImmutable $now): void
    {
        $this->recordThat(new HolidayCalendarChanged($this->tenantId(), $this->locationId(), $this->day->format('Y-m-d'), $now));
    }
}
