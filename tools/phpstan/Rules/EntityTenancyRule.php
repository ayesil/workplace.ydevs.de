<?php

declare(strict_types=1);

namespace Workplace\PHPStan\Rules;

use App\Shared\Domain\Tenancy\PlatformScoped;
use App\Shared\Domain\Tenancy\TenantOwned;
use Doctrine\ORM\Mapping\Entity;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Every Doctrine entity must state its tenancy: it implements TenantOwned or
 * carries #[PlatformScoped] (S01-S03, ADR-0005). An entity that does neither
 * would be invisible to the tenant filter.
 *
 * @implements Rule<InClassNode>
 */
final class EntityTenancyRule implements Rule
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $native = $class->getNativeReflection();

        if ([] === $native->getAttributes(Entity::class)) {
            return [];
        }

        $isTenantOwned = $class->implementsInterface(TenantOwned::class);
        $isPlatformScoped = [] !== $native->getAttributes(PlatformScoped::class);

        if ($isTenantOwned && $isPlatformScoped) {
            return [RuleErrorBuilder::message(\sprintf('Entity %s is both TenantOwned and #[PlatformScoped]; choose one.', $class->getName()))
                ->identifier('workplace.entityTenancy')
                ->build()];
        }

        if (!$isTenantOwned && !$isPlatformScoped) {
            return [RuleErrorBuilder::message(\sprintf('Entity %s must implement TenantOwned or carry #[PlatformScoped] (ADR-0005).', $class->getName()))
                ->identifier('workplace.entityTenancy')
                ->tip('Tenant data implements TenantOwned and maps a "tenantId" field; platform data (tenants, user accounts) uses #[PlatformScoped(reason: "...")].')
                ->build()];
        }

        return [];
    }
}
