<?php

declare(strict_types=1);

namespace App\Organisation\Application\People;

use App\Organisation\Domain\Department\DepartmentId;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Team\TeamId;

/** Filters, search, sort and page of the users list (S03-B06). */
final readonly class UserQuery
{
    public const array SORTS = ['name', '-name', 'status', '-status', 'joinedAt', '-joinedAt', 'personnelNumber', '-personnelNumber'];

    public const int MAX_PER_PAGE = 100;

    public function __construct(
        public ?string $search = null,
        public ?string $status = null,
        public ?DepartmentId $department = null,
        public ?TeamId $team = null,
        public ?LocationId $location = null,
        public ?string $roleId = null,
        public string $sort = 'name',
        public int $page = 1,
        public int $perPage = 25,
    ) {
    }
}
