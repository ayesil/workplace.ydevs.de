<?php

declare(strict_types=1);

namespace App\Audit\Infrastructure\Privacy;

use App\Audit\Domain\AuditEvent;
use App\Shared\Application\Privacy\DataSubject;
use App\Shared\Application\Privacy\PersonalDataExporter;
use Doctrine\DBAL\Connection;

/** Administrative actions the person performed in the tenant (S03-B18). Erasure keeps them (see `AuditEvent`). */
final readonly class AuditPersonalData implements PersonalDataExporter
{
    public function __construct(private Connection $connection)
    {
    }

    public function section(): string
    {
        return 'audit';
    }

    public function covers(): array
    {
        return [AuditEvent::class];
    }

    public function export(DataSubject $subject): array
    {
        return ['actions' => $this->connection->fetchAllAssociative(
            'SELECT occurred_at, action, subject_type, subject_id FROM audit_event WHERE tenant_id = ? AND actor_membership_id = ? ORDER BY occurred_at, sequence',
            [$subject->tenant->uuid()->toBinary(), $subject->membership->uuid()->toBinary()],
        )];
    }
}
