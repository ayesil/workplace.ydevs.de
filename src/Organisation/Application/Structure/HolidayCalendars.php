<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Holiday\CompanyDay;
use App\Organisation\Domain\Holiday\CompanyDayId;
use App\Organisation\Domain\Holiday\CompanyDayRepository;
use App\Organisation\Domain\Holiday\Holiday;
use App\Organisation\Domain\Holiday\StatutoryHolidays;
use App\Organisation\Domain\Location\LocationId;
use App\Organisation\Domain\Location\LocationRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/** Holiday calendar of a location: statutory holidays of its Bundesland plus company days (S03-B14). */
final readonly class HolidayCalendars
{
    public function __construct(
        private LocationRepository $locations,
        private CompanyDayRepository $companyDays,
        private TenantContext $tenantContext,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    /**
     * @return list<array{holiday: Holiday, companyDayId: ?string, locationId: ?string}> sorted by date
     */
    public function calendar(LocationId $id, int $year): array
    {
        self::assertYear($year);
        $location = $this->locations->get($id);

        $days = array_map(static fn (Holiday $holiday): array => ['holiday' => $holiday, 'companyDayId' => null, 'locationId' => null], StatutoryHolidays::for($location->bundesland(), $year));
        foreach ($this->companyDays->inYear($year, $id) as $day) {
            $days[] = ['holiday' => new Holiday($day->day(), 'company_day', 'company', $day->name()), 'companyDayId' => $day->id()->toString(), 'locationId' => $day->locationId()?->toString()];
        }
        usort($days, static fn (array $a, array $b): int => $a['holiday']->date <=> $b['holiday']->date);

        return $days;
    }

    /**
     * @return list<CompanyDay>
     */
    public function companyDays(int $year): array
    {
        self::assertYear($year);

        return $this->companyDays->inYear($year);
    }

    public function add(DateTimeImmutable $day, string $name, ?LocationId $location): CompanyDay
    {
        self::assertYear((int) $day->format('Y'));

        return $this->transactions->run(function () use ($day, $name, $location): CompanyDay {
            if ($location instanceof LocationId) {
                $this->locations->get($location);
            }
            $date = $day->format('Y-m-d');
            foreach ($this->companyDays->inYear((int) $day->format('Y')) as $existing) {
                $sameScope = $existing->locationId()?->toString() === $location?->toString();
                if ($sameScope && $existing->day()->format('Y-m-d') === $date) {
                    throw OrganisationProblem::companyDayTaken();
                }
            }

            $companyDay = new CompanyDay(CompanyDayId::fromUuid($this->ids->generate()), $this->tenantContext->tenantId(), $location, $day, $name, $this->clock->now());
            $this->companyDays->add($companyDay);
            $this->audit->record(AuditAction::CompanyDayAdded, ['day' => $date, 'name' => $name, 'locationId' => $location?->toString() ?? ''], 'CompanyDay', $companyDay->id()->toString());

            return $companyDay;
        });
    }

    public function remove(CompanyDayId $id): void
    {
        $this->transactions->run(function () use ($id): void {
            $day = $this->companyDays->get($id);
            $day->remove($this->clock->now());
            $this->companyDays->remove($day);
            $this->audit->record(AuditAction::CompanyDayRemoved, ['day' => $day->day()->format('Y-m-d'), 'name' => $day->name(), 'locationId' => $day->locationId()?->toString() ?? ''], 'CompanyDay', $id->toString());
        });
    }

    private static function assertYear(int $year): void
    {
        if ($year < StatutoryHolidays::FIRST_YEAR || $year > StatutoryHolidays::LAST_YEAR) {
            throw OrganisationProblem::yearOutOfRange();
        }
    }
}
