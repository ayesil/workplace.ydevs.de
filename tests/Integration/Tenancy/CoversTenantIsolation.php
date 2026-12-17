<?php

declare(strict_types=1);

namespace App\Tests\Integration\Tenancy;

use Attribute;

/**
 * Marks a test class that proves the isolation of tenant-owned entities
 * (S01-T02). `app:tests:tenant-coverage` reads these attributes.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class CoversTenantIsolation
{
    /**
     * @param class-string $entity
     */
    public function __construct(public string $entity)
    {
    }
}
