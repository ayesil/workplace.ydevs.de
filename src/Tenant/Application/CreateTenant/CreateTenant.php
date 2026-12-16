<?php

declare(strict_types=1);

namespace App\Tenant\Application\CreateTenant;

final readonly class CreateTenant
{
    public function __construct(
        public string $name,
        public string $slug,
        public string $ownerEmail,
        public string $ownerName,
    ) {
    }
}
