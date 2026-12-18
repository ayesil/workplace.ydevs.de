<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class TeamRequest
{
    public function __construct(
        #[Assert\Length(min: 1, max: 80, normalizer: 'trim')]
        public ?string $name = null,
        #[Assert\Length(max: 500)]
        public ?string $description = null,
        #[Assert\Uuid]
        public ?string $homeDepartmentId = null,
        #[Assert\Uuid]
        public ?string $leadMembershipId = null,
        #[Assert\Choice(callback: [LocationRequest::class, 'statuses'])]
        public ?string $status = null,
    ) {
    }
}
