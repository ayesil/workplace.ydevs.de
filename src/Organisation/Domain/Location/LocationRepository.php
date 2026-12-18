<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Location;

use App\Shared\Domain\Exception\ResourceNotFound;

interface LocationRepository
{
    public function add(Location $location): void;

    public function remove(Location $location): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(LocationId $id): Location;

    public function findByName(string $name): ?Location;

    /**
     * @return list<Location> sorted by name
     */
    public function all(): array;
}
