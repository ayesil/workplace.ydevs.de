<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MembershipRolesRequest
{
    /**
     * @param list<string> $roleIds
     */
    public function __construct(
        #[Assert\Count(max: 50)]
        #[Assert\All([new Assert\Uuid(message: 'validation.invalid')])]
        public array $roleIds = [],
    ) {
    }
}
