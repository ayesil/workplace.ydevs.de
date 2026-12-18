<?php

declare(strict_types=1);

namespace App\Tests\Api\Tenant;

use App\Tenant\Domain\Event\RoleAssigned;
use App\Tenant\Domain\Event\RoleRevoked;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[Group('regression')]
#[Group('step-01')]
final class RolesTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testMeListsTheGrantedPermissions(): void
    {
        [$ownerEmail, $tenant] = $this->account();
        [$employeeEmail] = $this->addMember($tenant, 'employee');

        $this->login($ownerEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/me');
        self::assertSame([
            'audit.event.view',
            'identity.mfa.manage_own',
            'identity.password.change_own',
            'identity.session.manage_own',
            'organisation.company.update',
            'organisation.department.manage',
            'organisation.holiday_calendar.manage',
            'organisation.invitation.manage',
            'organisation.location.manage',
            'organisation.role.assign_scoped',
            'organisation.setup.manage',
            'organisation.team.manage',
            'organisation.user.deactivate',
            'organisation.user.manage',
            'organisation.user.read',
            'privacy.registry.read',
            'privacy.subject.erase',
            'privacy.subject.export',
            'tenant.branding.manage',
            'tenant.entitlement.manage',
            'tenant.role.manage',
            'tenant.role.view',
            'tenant.settings.manage',
            'tenant.settings.view',
        ], $this->field('permissions'));

        $this->switchTo($employeeEmail);
        $this->client->request('GET', '/api/v1/me');
        self::assertSame(['identity.mfa.manage_own', 'identity.password.change_own', 'identity.session.manage_own'], $this->field('permissions'));
    }

    public function testEndpointsDenyWithoutThePermission(): void
    {
        [, $tenant] = $this->account();
        [$employeeEmail] = $this->addMember($tenant, 'employee');
        [$noRoleEmail] = $this->addMember($tenant, null);

        $this->login($employeeEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/v1/me/sessions');
        self::assertResponseIsSuccessful();

        $this->switchTo($noRoleEmail);
        $this->client->request('GET', '/api/v1/me/sessions');
        self::assertResponseStatusCodeSame(403, 'A member without roles has no permissions at all.');
    }

    public function testOwnerSeesTheTemplateRoles(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/roles');

        self::assertResponseIsSuccessful();
        $items = $this->field('items');
        self::assertIsArray($items);
        $templates = array_map(static fn (mixed $role): mixed => \is_array($role) ? $role['template'] : null, $items);
        sort($templates);
        self::assertSame(['admin', 'auditor', 'employee', 'hr', 'owner'], $templates);
    }

    public function testCreatesACustomRoleWithHeldPermissionsOnly(): void
    {
        [$ownerEmail, $tenant] = $this->account();
        [$adminEmail] = $this->addMember($tenant, 'admin');

        $this->login($ownerEmail, self::PASSWORD);
        $this->post('/api/v1/roles', ['name' => 'Prüfung extern', 'permissions' => ['audit.event.view']]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(['audit.event.view'], $this->field('permissions'));
        self::assertNull($this->field('template'));

        $this->post('/api/v1/roles', ['name' => 'Prüfung extern', 'permissions' => []]);
        self::assertResponseStatusCodeSame(409);

        $this->post('/api/v1/roles', ['name' => 'Unbekannt', 'permissions' => ['tenant.nothing.here']]);
        self::assertResponseStatusCodeSame(422);

        $this->switchTo($adminEmail);
        $this->post('/api/v1/roles', ['name' => 'Module', 'permissions' => ['tenant.entitlement.manage']]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/permission-delegation-denied', $this->field('type'));
    }

    public function testOwnerRoleCannotBeChanged(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->patch('/api/v1/roles/'.$this->roleId('owner'), ['permissions' => []]);

        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/owner-role-locked', $this->field('type'));
    }

    public function testAssignmentFollowsTheDelegationRule(): void
    {
        [$ownerEmail, $tenant] = $this->account();
        [$adminEmail] = $this->addMember($tenant, 'admin');
        [, $employeeMembership] = $this->addMember($tenant, 'employee');

        $this->login($adminEmail, self::PASSWORD);
        $auditor = $this->roleId('auditor');
        $employee = $this->roleId('employee');
        $this->put('/api/v1/memberships/'.$employeeMembership.'/roles', ['roleIds' => [$employee, $auditor]]);
        self::assertResponseStatusCodeSame(403, 'The admin does not hold audit.event.view.');

        $this->switchTo($ownerEmail);
        $this->put('/api/v1/memberships/'.$employeeMembership.'/roles', ['roleIds' => [$employee, $auditor]]);
        self::assertResponseStatusCodeSame(204);
        self::assertEquals(2, $this->connection()->fetchOne('SELECT COUNT(*) FROM outbox_message WHERE type = ? AND payload LIKE ?', [RoleAssigned::class, '%'.$employeeMembership.'%']), 'The employee role from the fixture and the auditor role.');

        $this->put('/api/v1/memberships/'.$employeeMembership.'/roles', ['roleIds' => [$employee]]);
        self::assertResponseStatusCodeSame(204);
        self::assertEquals(1, $this->connection()->fetchOne('SELECT COUNT(*) FROM outbox_message WHERE type = ? AND payload LIKE ?', [RoleRevoked::class, '%'.$employeeMembership.'%']));
    }

    public function testTheLastRoleManagerCannotLoseThePermission(): void
    {
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->put('/api/v1/memberships/'.$tenant->ownerMembershipId->toString().'/roles', ['roleIds' => [$this->roleId('employee')]]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/last-role-manager', $this->field('type'));

        $this->client->request('GET', '/api/v1/me');
        self::assertContains('tenant.role.manage', (array) $this->field('permissions'), 'Nothing changed.');
    }

    public function testRoleManagementCanBeRemovedWhileSomeoneElseKeepsIt(): void
    {
        [, $tenant] = $this->account();
        [$adminEmail] = $this->addMember($tenant, 'admin');

        $this->login($adminEmail, self::PASSWORD);
        $withoutManage = array_values(array_diff($this->rolePermissions('admin'), ['tenant.role.manage']));
        $this->patch('/api/v1/roles/'.$this->roleId('admin'), ['permissions' => $withoutManage]);

        self::assertResponseIsSuccessful('The owner still holds tenant.role.manage.');
        self::assertSame($withoutManage, $this->field('permissions'));
    }

    public function testOtherTenantsRolesAndMembershipsAreNotFound(): void
    {
        [$otherEmail, $other] = $this->account();
        $this->login($otherEmail, self::PASSWORD);
        $foreignRole = $this->roleId('employee');
        $this->client->getCookieJar()->clear();

        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/roles/'.$foreignRole);
        self::assertResponseStatusCodeSame(404);
        $this->put('/api/v1/memberships/'.$other->ownerMembershipId->toString().'/roles', ['roleIds' => []]);
        self::assertResponseStatusCodeSame(404);
        $this->put('/api/v1/memberships/'.$tenant->ownerMembershipId->toString().'/roles', ['roleIds' => [$this->roleId('owner'), $foreignRole]]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testClientSuppliedTenantIdIsIgnored(): void
    {
        [, $other] = $this->account();
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/me?tenantId='.$other->tenantId->toString(), server: ['HTTP_X_TENANT_ID' => $other->tenantId->toString()]);
        self::assertSame($tenant->tenantId->toString(), $this->field('tenant.id'));

        $this->client->request('GET', '/api/v1/roles?tenantId='.$other->tenantId->toString(), server: ['HTTP_X_TENANT_ID' => $other->tenantId->toString()]);
        $ownRoles = $this->field('items');
        self::assertIsArray($ownRoles);
        self::assertCount(5, $ownRoles, "Only the own tenant's template roles.");
    }

    private function switchTo(string $email): void
    {
        $this->client->getCookieJar()->clear();
        $this->login($email, self::PASSWORD);
        self::assertResponseIsSuccessful();
    }

    private function roleId(string $template): string
    {
        foreach ($this->roles() as $role) {
            if ($template === $role['template']) {
                self::assertIsString($role['id']);

                return $role['id'];
            }
        }

        self::fail('No role for template '.$template);
    }

    /**
     * @return list<string>
     */
    private function rolePermissions(string $template): array
    {
        foreach ($this->roles() as $role) {
            if ($template === $role['template']) {
                return array_values(array_filter((array) $role['permissions'], is_string(...)));
            }
        }

        self::fail('No role for template '.$template);
    }

    /**
     * @return list<array<mixed>>
     */
    private function roles(): array
    {
        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseIsSuccessful();
        $items = $this->field('items');
        self::assertIsArray($items);

        return array_values(array_filter($items, is_array(...)));
    }

    /**
     * @param array<string, mixed> $body
     */
    private function post(string $path, array $body): void
    {
        $this->client->jsonRequest('POST', $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function patch(string $path, array $body): void
    {
        $this->client->jsonRequest('PATCH', $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function put(string $path, array $body): void
    {
        $this->client->jsonRequest('PUT', $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }
}
