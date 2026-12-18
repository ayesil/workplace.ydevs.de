<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Location;

use App\Organisation\Domain\Address;
use App\Organisation\Domain\Event\LocationChanged;
use App\Organisation\Domain\Event\LocationCreated;
use App\Organisation\Domain\UnitStatus;
use App\Shared\Domain\Event\EventRecording;
use App\Shared\Domain\Event\RecordsEvents;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** A site of the company (S03-B02). The Bundesland decides the statutory holidays. */
#[ORM\Entity]
#[ORM\Table(name: 'organisation_location')]
#[ORM\UniqueConstraint(name: 'uniq_organisation_location_name', columns: ['tenant_id', 'name'])]
#[ORM\Index(name: 'idx_organisation_location_status', columns: ['tenant_id', 'status'])]
class Location implements TenantOwned, RecordsEvents
{
    use EventRecording;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $tenantId;

    #[ORM\Embedded(class: Address::class)]
    private Address $address;

    #[ORM\Column(length: 20, enumType: UnitStatus::class)]
    private UnitStatus $status = UnitStatus::Active;

    public function __construct(
        LocationId $id,
        TenantId $tenant,
        #[ORM\Column(length: 80)]
        private string $name,
        #[ORM\Column(length: 5, enumType: Bundesland::class)]
        private Bundesland $bundesland,
        #[ORM\Column(length: 64)]
        private string $timezone,
        ?Address $address,
        #[ORM\Column]
        private DateTimeImmutable $createdAt,
    ) {
        $this->id = $id->uuid();
        $this->tenantId = $tenant->uuid();
        $this->address = $address ?? new Address();
        $this->recordThat(new LocationCreated($tenant, $id, $bundesland->value, $createdAt));
    }

    public function id(): LocationId
    {
        return LocationId::fromUuid($this->id);
    }

    public function tenantId(): TenantId
    {
        return TenantId::fromUuid($this->tenantId);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function bundesland(): Bundesland
    {
        return $this->bundesland;
    }

    public function timezone(): string
    {
        return $this->timezone;
    }

    public function address(): Address
    {
        return $this->address;
    }

    public function status(): UnitStatus
    {
        return $this->status;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @param list<string> $changed field names
     */
    public function change(string $name, Bundesland $bundesland, string $timezone, Address $address, UnitStatus $status, DateTimeImmutable $now, array $changed): void
    {
        $this->name = $name;
        $this->bundesland = $bundesland;
        $this->timezone = $timezone;
        $this->address = $address;
        $this->status = $status;
        if ([] !== $changed) {
            $this->recordThat(new LocationChanged($this->tenantId(), $this->id(), $changed, $now));
        }
    }
}
