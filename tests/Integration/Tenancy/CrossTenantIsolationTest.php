<?php

declare(strict_types=1);

namespace App\Tests\Integration\Tenancy;

use App\Identity\Application\Api\SecurityPolicy;
use App\Identity\Domain\Session\IpPrefix;
use App\Identity\Domain\Session\UserAgentFamily;
use App\Identity\Domain\Session\UserSession;
use App\Identity\Domain\Session\UserSessionId;
use App\Identity\Domain\Session\UserSessionRepository;
use App\Shared\Domain\Exception\ResourceNotFound;
use App\Tenant\Application\Entitlement\TenantEntitlements;
use App\Tenant\Application\Settings\TenantSecurityPolicy;
use App\Tenant\Domain\Entitlement\ModuleEntitlement;
use App\Tenant\Domain\Entitlement\ModuleEntitlementRepository;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleId;
use App\Tenant\Domain\Role\RolePermission;
use App\Tenant\Domain\Role\RoleRepository;
use App\Tenant\Domain\Setting\TenantSetting;
use App\Tenant\Domain\Setting\TenantSettingRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Repository-level isolation for every tenant-owned entity of Step 01
 * (S01-S01). API-level isolation is covered by RolesTest, MySessionsTest and
 * EntitlementsTest.
 */
#[Group('regression')]
#[Group('step-01')]
#[CoversTenantIsolation(Membership::class)]
#[CoversTenantIsolation(Role::class)]
#[CoversTenantIsolation(RolePermission::class)]
#[CoversTenantIsolation(MembershipRole::class)]
#[CoversTenantIsolation(ModuleEntitlement::class)]
#[CoversTenantIsolation(TenantSetting::class)]
#[CoversTenantIsolation(UserSession::class)]
final class CrossTenantIsolationTest extends KernelTestCase
{
    use CrossTenantAccess;

    public function testMembershipsAndRoles(): void
    {
        $fixture = $this->twoTenants();
        $a = $fixture['a'];
        $b = $fixture['b'];

        $this->inTenant($a['tenant'], function () use ($a, $b): void {
            $memberships = self::getContainer()->get(MembershipRepository::class);
            $roles = self::getContainer()->get(RoleRepository::class);

            self::assertOnlyTenant($a['tenant'], $memberships->all());
            self::assertCount(4, $memberships->all());
            self::assertOnlyTenant($a['tenant'], $roles->all());
            self::assertSame([], $roles->assignmentsOf($b['members']['admin']['membership']));
            self::assertSame([], $roles->permissionsOf($b['members']['owner']['membership']));
            self::assertNotSame([], $roles->permissionsOf($a['members']['owner']['membership']));

            $entityManager = self::getContainer()->get(EntityManagerInterface::class);
            self::assertOnlyTenant($a['tenant'], $entityManager->getRepository(RolePermission::class)->findAll());
            self::assertOnlyTenant($a['tenant'], $entityManager->getRepository(MembershipRole::class)->findAll());

            try {
                $memberships->get($b['members']['employee']['membership']);
                self::fail("Another tenant's membership must not be found.");
            } catch (ResourceNotFound) {
            }

            $foreignRole = self::getContainer()->get(EntityManagerInterface::class)->getConnection()->fetchOne('SELECT id FROM tenant_role WHERE tenant_id = ? LIMIT 1', [$b['tenant']->uuid()->toBinary()]);
            self::assertIsString($foreignRole);
            $this->expectException(ResourceNotFound::class);
            $roles->get(RoleId::fromUuid(Uuid::fromBinary($foreignRole)));
        });
    }

    public function testSettingsAndEntitlements(): void
    {
        $fixture = $this->twoTenants();
        foreach ($fixture as $side) {
            $this->inTenant($side['tenant'], static function () use ($side): void {
                self::getContainer()->get(TenantSecurityPolicy::class)->save($side['tenant'], new SecurityPolicy());
                self::getContainer()->get(TenantEntitlements::class)->change(['probe' => true]);
                self::getContainer()->get(EntityManagerInterface::class)->flush();
            });
        }

        $a = $fixture['a']['tenant'];
        $this->inTenant($a, static function () use ($a): void {
            $setting = self::getContainer()->get(TenantSettingRepository::class)->find(TenantSecurityPolicy::SETTING);
            self::assertNotNull($setting);
            self::assertTrue($setting->tenantId()->equals($a));
            self::assertOnlyTenant($a, self::getContainer()->get(EntityManagerInterface::class)->getRepository(TenantSetting::class)->findAll());

            $entitlements = self::getContainer()->get(ModuleEntitlementRepository::class);
            self::assertOnlyTenant($a, $entitlements->all());
            self::assertTrue($entitlements->find('probe')?->tenantId()->equals($a));
        });
    }

    public function testUserSessions(): void
    {
        $fixture = $this->twoTenants();
        $ids = [];
        foreach ($fixture as $key => $side) {
            $ids[$key] = $this->inTenant($side['tenant'], static function () use ($side): UserSessionId {
                $session = new UserSession(UserSessionId::fromUuid(Uuid::v7()), $side['tenant'], $side['members']['employee']['user'], $side['members']['employee']['membership'], UserAgentFamily::fromHeader(null), IpPrefix::fromAddress('198.51.100.1'), new DateTimeImmutable());
                self::getContainer()->get(UserSessionRepository::class)->add($session);
                self::getContainer()->get(EntityManagerInterface::class)->flush();

                return $session->id();
            });
        }

        self::getContainer()->get(EntityManagerInterface::class)->clear();
        $a = $fixture['a'];
        $b = $fixture['b'];
        $this->inTenant($a['tenant'], static function () use ($a, $b, $ids): void {
            $sessions = self::getContainer()->get(UserSessionRepository::class);
            self::assertNull($sessions->find($ids['b']));
            self::assertNotNull($sessions->find($ids['a']));
            self::assertSame([], $sessions->openForUser($b['members']['employee']['user']));
            self::assertOnlyTenant($a['tenant'], $sessions->openForUser($a['members']['employee']['user']));
        });
    }
}
