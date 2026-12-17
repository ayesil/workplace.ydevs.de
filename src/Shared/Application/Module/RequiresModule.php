<?php

declare(strict_types=1);

namespace App\Shared\Application\Module;

use Attribute;

/**
 * On a controller class or action: the route answers 404 when the tenant has
 * the module switched off, as if the route did not exist (S01-B28).
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class RequiresModule
{
    public function __construct(public string $module)
    {
    }
}
