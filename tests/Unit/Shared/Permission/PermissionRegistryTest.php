<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Permission;

use App\Shared\Application\Permission\PermissionDefinition;
use App\Shared\Application\Permission\PermissionProvider;
use App\Shared\Application\Permission\PermissionRegistry;
use App\Shared\Application\Permission\RoleTemplate;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('step-01')]
final class PermissionRegistryTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidNames(): iterable
    {
        yield 'two parts' => ['tenant.manage'];
        yield 'upper case' => ['Tenant.role.manage'];
        yield 'four parts' => ['tenant.role.manage.all'];
        yield 'hyphen' => ['tenant.role-x.manage'];
    }

    #[DataProvider('invalidNames')]
    public function testRejectsNamesOutsideTheConvention(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PermissionDefinition($name, 'x', []);
    }

    public function testCollectsSortsAndResolvesTemplates(): void
    {
        $registry = new PermissionRegistry([
            $this->provider(new PermissionDefinition('tenant.role.manage', 'Manage roles', [RoleTemplate::Owner, RoleTemplate::Admin])),
            $this->provider(new PermissionDefinition('audit.event.view', 'Read audit', [RoleTemplate::Auditor])),
        ]);

        self::assertSame(['audit.event.view', 'tenant.role.manage'], array_keys($registry->all()));
        self::assertTrue($registry->has('audit.event.view'));
        self::assertFalse($registry->has('audit.event.delete'));
        self::assertSame(['tenant.role.manage'], $registry->namesFor(RoleTemplate::Admin));
        self::assertSame(['audit.event.view'], $registry->namesFor(RoleTemplate::Auditor));
        self::assertSame('tenant', $registry->get('tenant.role.manage')->module());
    }

    public function testRejectsDuplicates(): void
    {
        $registry = new PermissionRegistry([
            $this->provider(new PermissionDefinition('tenant.role.manage', 'a', [])),
            $this->provider(new PermissionDefinition('tenant.role.manage', 'b', [])),
        ]);

        $this->expectException(LogicException::class);
        $registry->all();
    }

    private function provider(PermissionDefinition $definition): PermissionProvider
    {
        return new readonly class($definition) implements PermissionProvider {
            public function __construct(private PermissionDefinition $definition)
            {
            }

            public function permissions(): array
            {
                return [$this->definition];
            }
        };
    }
}
