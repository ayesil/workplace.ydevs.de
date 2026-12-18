<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Doctrine;

use App\Organisation\Application\Privacy\RetentionSettings;
use App\Organisation\Domain\Company\Company;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(RetentionSettings::class)]
final readonly class DbalRetentionSettings implements RetentionSettings
{
    public function __construct(private Connection $connection)
    {
    }

    public function anonymiseAfterMonths(): array
    {
        // Across tenants for the anonymisation job, without the ORM tenant filter; one number per tenant.
        $rows = $this->connection->fetchAllAssociative('SELECT tenant_id AS t, anonymise_after_months AS m FROM organisation_company WHERE anonymise_after_months <> ?', [Company::DEFAULT_ANONYMISE_AFTER_MONTHS]);
        $result = [];
        foreach ($rows as $row) {
            if (\is_string($row['t']) && is_numeric($row['m'])) {
                $result[Uuid::fromBinary($row['t'])->toRfc4122()] = (int) $row['m'];
            }
        }

        return $result;
    }
}
