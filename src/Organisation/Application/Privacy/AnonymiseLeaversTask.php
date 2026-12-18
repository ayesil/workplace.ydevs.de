<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

use App\Organisation\Domain\Company\Company;
use App\Organisation\Domain\Privacy\ErasureReport;
use App\Organisation\Domain\Privacy\ErasureReportRepository;
use App\Organisation\Domain\Privacy\ErasureTrigger;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tenant\Application\Api\TenantDirectory;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

/**
 * Anonymises people whose deactivation is older than the company's retention
 * period (S03-B16, US-ORG-006) and deletes erasure reports after 3 years.
 * Chunked: at most 50 people and 30 seconds per run; logs counts only.
 */
#[AsPeriodicTask(frequency: '1 hour', schedule: 'default')]
final readonly class AnonymiseLeaversTask
{
    public const int MAX_PEOPLE = 50;

    public const int MAX_SECONDS = 30;

    private const int PAGE = 200;

    private const string REASON = 'Retention period after deactivation ended';

    public function __construct(
        private TenantDirectory $directory,
        private RetentionSettings $settings,
        private SubjectErasure $erasure,
        private ErasureReportRepository $reports,
        private TenantContext $tenantContext,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{anonymised: int, reportsDeleted: int}
     */
    public function __invoke(): array
    {
        $now = $this->clock->now();
        $started = microtime(true);
        $months = $this->settings->anonymiseAfterMonths();
        // The shortest possible period bounds the query; each row is checked against its tenant's period.
        $before = $now->modify(\sprintf('-%d months', min([Company::DEFAULT_ANONYMISE_AFTER_MONTHS, ...array_values($months)])));

        $anonymised = 0;
        $cursor = null;
        do {
            $page = $this->directory->suspendedBefore($before, $cursor, self::PAGE);
            foreach ($page as $row) {
                $cursor = [$row['suspendedAt'], $row['membershipId']];
                $due = $now->modify(\sprintf('-%d months', $months[$row['tenantId']] ?? Company::DEFAULT_ANONYMISE_AFTER_MONTHS));
                if (new DateTimeImmutable($row['suspendedAt']) >= $due) {
                    continue;
                }
                $this->tenantContext->runAsTenant(TenantId::fromString($row['tenantId']), fn (): ErasureReport => $this->erasure->erase(MembershipId::fromString($row['membershipId']), ErasureTrigger::Retention, self::REASON));
                ++$anonymised;
                if ($anonymised >= self::MAX_PEOPLE || microtime(true) - $started > self::MAX_SECONDS) {
                    break 2;
                }
            }
        } while (self::PAGE === \count($page));

        $deleted = $this->reports->deleteExecutedBefore($now->modify(\sprintf('-%d years', ErasureReport::RETENTION_YEARS)), 500);
        if ($anonymised > 0 || $deleted > 0) {
            $this->logger->info('Anonymisation job finished.', ['anonymised' => $anonymised, 'reportsDeleted' => $deleted]);
        }

        return ['anonymised' => $anonymised, 'reportsDeleted' => $deleted];
    }
}
