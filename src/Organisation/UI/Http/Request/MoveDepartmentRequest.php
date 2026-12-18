<?php

declare(strict_types=1);

namespace App\Organisation\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

/** `parentId` null moves the department to the top level. */
final readonly class MoveDepartmentRequest
{
    public function __construct(
        #[Assert\Uuid]
        public ?string $parentId = null,
    ) {
    }
}
