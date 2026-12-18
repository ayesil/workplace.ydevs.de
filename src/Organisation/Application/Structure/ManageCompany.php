<?php

declare(strict_types=1);

namespace App\Organisation\Application\Structure;

use App\Organisation\Domain\Company\Company;
use App\Organisation\Domain\Company\CompanyRepository;
use App\Shared\Application\Audit\AuditAction;
use App\Shared\Application\Audit\AuditLog;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Application\Transaction\TransactionRunner;
use App\Shared\Domain\Id\IdGenerator;
use App\Tenant\Application\Api\TenantDirectory;
use Psr\Clock\ClockInterface;

/** Company data (S03-B01). Before the first save the tenant name is the legal name. */
final readonly class ManageCompany
{
    public function __construct(
        private CompanyRepository $companies,
        private TenantContext $tenantContext,
        private TenantDirectory $tenants,
        private TransactionRunner $transactions,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private AuditLog $audit,
    ) {
    }

    public function current(): Company
    {
        return $this->companies->current() ?? $this->blank();
    }

    public function update(CompanyChange $change): Company
    {
        return $this->transactions->run(function () use ($change): Company {
            $company = $this->companies->current();
            if (!$company instanceof Company) {
                $company = $this->blank();
                $this->companies->add($company);
            }

            $before = self::snapshot($company);
            $legalName = $change->legalName ?? $company->legalName();
            $address = $change->address ?? $company->address();
            $vatId = $change->vatIdGiven ? $change->vatId : $company->vatId();
            $locale = $change->defaultLocale ?? $company->defaultLocale();
            $timezone = $change->timezone ?? $company->timezone();
            $months = $change->anonymiseAfterMonths ?? $company->anonymiseAfterMonths();
            $after = ['legalName' => $legalName, 'address' => $address->toArray(), 'vatId' => $vatId, 'defaultLocale' => $locale, 'timezone' => $timezone, 'anonymiseAfterMonths' => $months];
            $changed = array_keys(array_filter($after, static fn (mixed $value, string $key): bool => $value !== $before[$key], \ARRAY_FILTER_USE_BOTH));

            $company->change($legalName, $address, $vatId, $locale, $timezone, $months, $this->clock->now(), $changed);
            if ([] !== $changed) {
                $this->audit->record(AuditAction::CompanyUpdated, ['changed' => $changed], 'Company', $company->tenantId()->toString());
            }

            return $company;
        });
    }

    private function blank(): Company
    {
        $tenant = $this->tenantContext->tenantId();

        return new Company($this->ids->generate(), $tenant, $this->tenants->name($tenant) ?? '', $this->clock->now());
    }

    /**
     * @return array<string, mixed>
     */
    private static function snapshot(Company $company): array
    {
        return ['legalName' => $company->legalName(), 'address' => $company->address()->toArray(), 'vatId' => $company->vatId(), 'defaultLocale' => $company->defaultLocale(), 'timezone' => $company->timezone(), 'anonymiseAfterMonths' => $company->anonymiseAfterMonths()];
    }
}
