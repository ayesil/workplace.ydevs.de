<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use App\Organisation\Application\People\UserQuery;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class UserListQuery
{
    public function __construct(
        #[Assert\Length(max: 100)]
        public ?string $q = null,
        #[Assert\Choice(choices: ['invited', 'active', 'suspended'])]
        public ?string $status = null,
        #[Assert\Uuid]
        public ?string $departmentId = null,
        #[Assert\Uuid]
        public ?string $teamId = null,
        #[Assert\Uuid]
        public ?string $locationId = null,
        #[Assert\Uuid]
        public ?string $roleId = null,
        #[Assert\Choice(choices: UserQuery::SORTS)]
        public string $sort = 'name',
        #[Assert\Range(min: 1, max: 10000)]
        public int $page = 1,
        #[Assert\Range(min: 1, max: UserQuery::MAX_PER_PAGE)]
        public int $perPage = 25,
    ) {
    }
}
