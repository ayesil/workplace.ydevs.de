<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Holiday;

use App\Organisation\Domain\Location\LocationId;
use App\Shared\Domain\Exception\ResourceNotFound;

interface CompanyDayRepository
{
    public function add(CompanyDay $day): void;

    public function remove(CompanyDay $day): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(CompanyDayId $id): CompanyDay;

    /**
     * Company days of the year; with a location, those for every location
     * plus those of that location.
     *
     * @return list<CompanyDay> sorted by date
     */
    public function inYear(int $year, ?LocationId $location = null): array;

    public function locationInUse(LocationId $location): bool;
}
