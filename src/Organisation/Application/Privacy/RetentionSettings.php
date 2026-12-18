<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

interface RetentionSettings
{
    /**
     * Months after deactivation per tenant where the company changed the default.
     *
     * @return array<string, int> tenant ID => months
     */
    public function anonymiseAfterMonths(): array;
}
