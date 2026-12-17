<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tools\PHPStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Workplace\PHPStan\Rules\EntityTenancyRule;

/**
 * @extends RuleTestCase<EntityTenancyRule>
 */
final class EntityTenancyRuleTest extends RuleTestCase
{
    public function testEntitiesMustDeclareTheirTenancy(): void
    {
        $this->analyse([__DIR__.'/data/entity-tenancy.php'], [
            [
                'Entity EntityTenancyFixtures\UndeclaredEntity must implement TenantOwned or carry #[PlatformScoped] (ADR-0005).',
                28,
                'Tenant data implements TenantOwned and maps a "tenantId" field; platform data (tenants, user accounts) uses #[PlatformScoped(reason: "...")].',
            ],
            ['Entity EntityTenancyFixtures\BothEntity is both TenantOwned and #[PlatformScoped]; choose one.', 33],
        ]);
    }

    protected function getRule(): Rule
    {
        return new EntityTenancyRule();
    }
}
