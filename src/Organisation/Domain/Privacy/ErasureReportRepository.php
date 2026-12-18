<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Privacy;

use DateTimeImmutable;

interface ErasureReportRepository
{
    public function add(ErasureReport $report): void;

    /**
     * @return list<ErasureReport> newest first
     */
    public function latest(int $limit): array;

    /** Deletes reports older than $before in all tenants; returns the count. */
    public function deleteExecutedBefore(DateTimeImmutable $before, int $limit): int;
}
