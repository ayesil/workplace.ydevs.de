<?php

declare(strict_types=1);

namespace App\Shared\Domain\Privacy;

use Attribute;

/**
 * Tags a property that holds personal data. The registry built from these tags
 * drives data export, deletion and the works-council information sheet (S01-B08).
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class PersonalData
{
    /**
     * @param string $retention plain-language retention rule, e.g. "until the account is deleted"
     */
    public function __construct(
        public PersonalDataCategory $category,
        public string $retention,
    ) {
    }
}
