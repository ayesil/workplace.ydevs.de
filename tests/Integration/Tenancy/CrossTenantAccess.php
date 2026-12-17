<?php

declare(strict_types=1);

namespace App\Tests\Integration\Tenancy;

use App\Identity\Application\Api\IdentityFacade;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Id\UserId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Shared\Domain\Tenancy\TenantOwned;
use App\Tenant\Application\CreateTenant\CreateTenant;
use App\Tenant\Application\CreateTenant\CreateTenantHandler;
use App\Tenant\Domain\Membership;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\Domain\Role\MembershipRole;
use App\Tenant\Domain\Role\Role;
use App\Tenant\Domain\Role\RoleRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

/**
 * The two-tenant fixture (S01-T01): TenantA and TenantB, each with an owner,
 * an admin, an employee and an auditor. Tests use it to prove that IDs of the
 * other tenant are not found and lists never contain its rows.
 *
 * @phpstan-require-extends KernelTestCase
 */
trait CrossTenantAccess
{
    /**
     * @return array{a: array{tenant: TenantId, members: array<string, array{user: UserId, membership: MembershipId}>}, b: array{tenant: TenantId, members: array<string, array{user: UserId, membership: MembershipId}>}}
     */
    protected function twoTenants(): array
    {
        return ['a' => $this->fixtureTenant('tenant-a'), 'b' => $this->fixtureTenant('tenant-b')];
    }

    /**
     * Runs $operation inside $tenant and returns its result.
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    protected function inTenant(TenantId $tenant, callable $operation): mixed
    {
        $context = self::getContainer()->get(TenantContext::class);
        $context->reset();

        return $context->runAsTenant($tenant, $operation);
    }

    /**
     * @param iterable<TenantOwned> $rows
     */
    protected static function assertOnlyTenant(TenantId $tenant, iterable $rows): void
    {
        $count = 0;
        foreach ($rows as $row) {
            self::assertTrue($row->tenantId()->equals($tenant), \sprintf('%s of another tenant in a list.', $row::class));
            ++$count;
        }

        self::assertGreaterThan(0, $count, 'The list must contain the own rows.');
    }

    /**
     * @return array{tenant: TenantId, members: array<string, array{user: UserId, membership: MembershipId}>}
     */
    private function fixtureTenant(string $prefix): array
    {
        $container = self::getContainer();
        $container->get(TenantContext::class)->reset();
        $slug = $prefix.'-'.bin2hex(random_bytes(4));
        $created = $container->get(CreateTenantHandler::class)(new CreateTenant(strtoupper($prefix).' GmbH', $slug, $slug.'-owner@example.test', 'Owner '.$prefix));
        $members = ['owner' => ['user' => $created->ownerId, 'membership' => $created->ownerMembershipId]];

        foreach (['admin', 'employee', 'auditor'] as $template) {
            $userId = $container->get(IdentityFacade::class)->findOrCreateAccount($slug.'-'.$template.'@example.test', $template, 'de-DE');
            $membershipId = $this->inTenant($created->tenantId, static function () use ($container, $created, $userId, $template): MembershipId {
                $now = new DateTimeImmutable();
                $membership = new Membership(MembershipId::fromUuid(Uuid::v7()), $created->tenantId, $userId, $now);
                $membership->activate($now);
                $container->get(MembershipRepository::class)->add($membership);
                $role = $container->get(RoleRepository::class)->findByTemplate($template);
                self::assertInstanceOf(Role::class, $role);
                $container->get(RoleRepository::class)->assign(new MembershipRole(Uuid::v7(), $created->tenantId, $membership->id(), $role->id(), $now));
                $container->get(EntityManagerInterface::class)->flush();

                return $membership->id();
            });
            $members[$template] = ['user' => $userId, 'membership' => $membershipId];
        }

        $container->get(TenantContext::class)->reset();
        $container->get(EntityManagerInterface::class)->clear();

        return ['tenant' => $created->tenantId, 'members' => $members];
    }
}
