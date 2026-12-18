<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Holiday;

use DateTimeImmutable;

final readonly class Holiday
{
    public function __construct(
        public DateTimeImmutable $date,
        /** Stable key for translation, for example `corpus_christi`. */
        public string $key,
        /** `statutory` or `company`. */
        public string $kind,
        /** German name of a statutory holiday, or the name a company gave its day. */
        public string $name,
    ) {
    }
}
