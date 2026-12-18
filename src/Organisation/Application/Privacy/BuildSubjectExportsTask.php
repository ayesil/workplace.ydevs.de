<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

use App\Organisation\Domain\Privacy\SubjectExportRepository;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Tenancy\TenantId;
use Psr\Clock\ClockInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;
use Symfony\Component\Uid\Uuid;

/** Builds queued subject exports and deletes expired ones (S03-B18, S03-S07). At most 3 builds per tick. */
#[AsPeriodicTask(frequency: '1 minute', schedule: 'default')]
final readonly class BuildSubjectExportsTask
{
    public const int BUILDS_PER_TICK = 3;

    public function __construct(
        private SubjectExportRepository $exports,
        private SubjectExports $service,
        private TenantContext $tenantContext,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array{built: int, expired: int}
     */
    public function __invoke(): array
    {
        $built = 0;
        foreach ($this->exports->queued(self::BUILDS_PER_TICK) as $row) {
            $this->tenantContext->runAsTenant(TenantId::fromString($row['tenantId']), fn () => $this->service->build(Uuid::fromString($row['id'])));
            ++$built;
        }
        $expired = 0;
        foreach ($this->exports->expired($this->clock->now(), 100) as $row) {
            $this->tenantContext->runAsTenant(TenantId::fromString($row['tenantId']), fn () => $this->service->expire(Uuid::fromString($row['id'])));
            ++$expired;
        }

        return ['built' => $built, 'expired' => $expired];
    }
}
