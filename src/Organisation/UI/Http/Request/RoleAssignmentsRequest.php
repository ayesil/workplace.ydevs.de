<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RoleAssignmentsRequest
{
    /**
     * @param list<array{roleId?: mixed, scopeType?: mixed, scopeId?: mixed}> $assignments
     */
    public function __construct(
        #[Assert\Count(max: 30)]
        #[Assert\All([new Assert\Collection(fields: [
            'roleId' => [new Assert\NotBlank(), new Assert\Uuid()],
            'scopeType' => new Assert\Optional([new Assert\Choice(choices: ['location', 'department', 'team'])]),
            'scopeId' => new Assert\Optional([new Assert\Uuid()]),
        ])])]
        public array $assignments = [],
    ) {
    }
}
