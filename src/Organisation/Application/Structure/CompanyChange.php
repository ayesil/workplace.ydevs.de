<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Address;

/** A partial change: null keeps the current value; `vatIdGiven` distinguishes "clear" from "keep". */
final readonly class CompanyChange
{
    public function __construct(
        public ?string $legalName = null,
        public ?Address $address = null,
        public ?string $vatId = null,
        public bool $vatIdGiven = false,
        public ?string $defaultLocale = null,
        public ?string $timezone = null,
        public ?int $anonymiseAfterMonths = null,
    ) {
    }
}
