<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Company;

interface CompanyRepository
{
    public function add(Company $company): void;

    /** The company of the current tenant, or null before it is first saved. */
    public function current(): ?Company;
}
