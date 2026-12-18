<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class DepartmentRequest
{
    public function __construct(
        #[Assert\Length(min: 1, max: 80, normalizer: 'trim')]
        public ?string $name = null,
        #[Assert\Uuid]
        public ?string $parentId = null,
        #[Assert\Length(max: 20)]
        public ?string $code = null,
        #[Assert\Uuid]
        public ?string $headMembershipId = null,
        #[Assert\Choice(callback: [LocationRequest::class, 'statuses'])]
        public ?string $status = null,
    ) {
    }
}
