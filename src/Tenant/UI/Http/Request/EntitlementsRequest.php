<?php

declare(strict_types=1);

namespace App\Tenant\UI\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EntitlementsRequest
{
    /**
     * @param array<string, bool> $modules
     */
    public function __construct(
        #[Assert\Count(min: 1, max: 100)]
        #[Assert\All([new Assert\Type('bool')])]
        public array $modules = [],
    ) {
    }
}
