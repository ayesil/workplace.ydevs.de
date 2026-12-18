<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Address;
use App\Organisation\Domain\Location\Bundesland;
use App\Organisation\Domain\Location\Location;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Location\LocationRepository;
use App\Organisation\Domain\UnitStatus;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use Psr\Clock\ClockInterface;

/** Locations (S03-B02). */
final readonly class ManageLocations
{
    public function __construct(
        private LocationRepository $locations,
        private UnitReferences $references,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    public function create(string $name, Bundesland $bundesland, string $timezone, ?Address $address): Location
    {
        return $this->transactions->run(function () use ($name, $bundesland, $timezone, $address): Location {
            if ($this->locations->findByName($name) instanceof Location) {
                throw OrganisationProblem::nameTaken();
            }
            $location = new Location(LocationId::fromUuid($this->ids->generate()), $this->tenantContext->tenantId(), $name, $bundesland, $timezone, $address, $this->clock->now());
            $this->locations->add($location);
            $this->audit->record(AuditAction::LocationCreated, ['name' => $name, 'bundesland' => $bundesland->value], 'Location', $location->id()->toString());

            return $location;
        });
    }

    public function update(LocationId $id, ?string $name, ?Bundesland $bundesland, ?string $timezone, ?Address $address, ?UnitStatus $status): Location
    {
        return $this->transactions->run(function () use ($id, $name, $bundesland, $timezone, $address, $status): Location {
            $location = $this->locations->get($id);
            $name ??= $location->name();
            $other = $this->locations->findByName($name);
            if ($other instanceof Location && !$other->id()->equals($id)) {
                throw OrganisationProblem::nameTaken();
            }

            $after = ['name' => $name, 'bundesland' => $bundesland ?? $location->bundesland(), 'timezone' => $timezone ?? $location->timezone(), 'address' => ($address ?? $location->address())->toArray(), 'status' => $status ?? $location->status()];
            $before = ['name' => $location->name(), 'bundesland' => $location->bundesland(), 'timezone' => $location->timezone(), 'address' => $location->address()->toArray(), 'status' => $location->status()];
            $changed = array_keys(array_filter($after, static fn (mixed $value, string $key): bool => $value !== $before[$key], \ARRAY_FILTER_USE_BOTH));

            $location->change($name, $after['bundesland'], $after['timezone'], $address ?? $location->address(), $after['status'], $this->clock->now(), $changed);
            if ([] !== $changed) {
                $this->audit->record(AuditAction::LocationChanged, ['changed' => $changed], 'Location', $id->toString());
            }

            return $location;
        });
    }

    public function delete(LocationId $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $location = $this->locations->get($id);
            if ($this->references->locationInUse($id)) {
                throw OrganisationProblem::inUse();
            }
            $this->locations->remove($location);
            $this->audit->record(AuditAction::LocationDeleted, ['name' => $location->name()], 'Location', $id->toString());
        });
    }
}
