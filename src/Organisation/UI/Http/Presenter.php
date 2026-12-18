<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http;

use App\Organisation\Domain\Company\Company;
use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Location\Location;
use App\Organisation\Domain\Team\Team;

/** JSON shapes of the Organisation API (schemas in nelmio_api_doc.yaml). */
final class Presenter
{
    /**
     * @return array<string, mixed>
     */
    public static function company(Company $company): array
    {
        return [
            'legalName' => $company->legalName(),
            'address' => $company->address()->toArray(),
            'vatId' => $company->vatId(),
            'defaultLocale' => $company->defaultLocale(),
            'timezone' => $company->timezone(),
            'anonymiseAfterMonths' => $company->anonymiseAfterMonths(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function location(Location $location): array
    {
        return [
            'id' => $location->id()->toString(),
            'name' => $location->name(),
            'bundesland' => $location->bundesland()->value,
            'timezone' => $location->timezone(),
            'address' => $location->address()->toArray(),
            'status' => $location->status()->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function department(Department $department): array
    {
        return [
            'id' => $department->id()->toString(),
            'name' => $department->name(),
            'code' => $department->code(),
            'parentId' => $department->parentId()?->toString(),
            'depth' => $department->depth(),
            'headMembershipId' => $department->headMembershipId()?->toString(),
            'status' => $department->status()->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function team(Team $team, int $memberCount): array
    {
        return [
            'id' => $team->id()->toString(),
            'name' => $team->name(),
            'description' => $team->description(),
            'homeDepartmentId' => $team->homeDepartmentId()?->toString(),
            'leadMembershipId' => $team->leadMembershipId()?->toString(),
            'status' => $team->status()->value,
            'memberCount' => $memberCount,
        ];
    }
}
