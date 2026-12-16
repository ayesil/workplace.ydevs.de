<?php

declare(strict_types=1);

namespace App\Shared\Domain\Tenancy;

use Attribute;

/**
 * Marks an entity that deliberately has no tenant (for example tenants and user
 * accounts). Every Doctrine entity must be either TenantOwned or PlatformScoped;
 * a PHPStan rule enforces this (S01-S03).
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PlatformScoped
{
    public function __construct(public string $reason)
    {
    }
}
