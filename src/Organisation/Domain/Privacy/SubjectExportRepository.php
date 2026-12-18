<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Privacy;

use App\Shared\Domain\Exception\ResourceNotFound;
use DateTimeImmutable;
use Symfony\Component\Uid\Uuid;

interface SubjectExportRepository
{
    public function add(SubjectExport $export): void;

    public function remove(SubjectExport $export): void;

    /**
     * @throws ResourceNotFound
     */
    public function get(Uuid $id): SubjectExport;

    /**
     * @return list<SubjectExport> newest first
     */
    public function requestedBy(Uuid $membership): array;

    /**
     * @return list<SubjectExport>
     */
    public function ofSubject(Uuid $membership): array;

    /**
     * Queued exports of all tenants, oldest first (DBAL, no tenant filter).
     *
     * @return list<array{tenantId: string, id: string}>
     */
    public function queued(int $limit): array;

    /**
     * Exports of all tenants past their deadline (DBAL, no tenant filter).
     *
     * @return list<array{tenantId: string, id: string}>
     */
    public function expired(DateTimeImmutable $now, int $limit): array;
}
