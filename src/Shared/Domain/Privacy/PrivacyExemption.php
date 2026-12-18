<?php

declare(strict_types=1);

namespace App\Shared\Domain\Privacy;

use Attribute;

/**
 * An entity with `#[PersonalData]` fields that is deliberately left out of
 * subject export or erasure. The reason appears in the registry and the
 * privacy contract test.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PrivacyExemption
{
    public function __construct(
        public ?string $export = null,
        public ?string $erasure = null,
    ) {
    }
}
