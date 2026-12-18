<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Tests\Api\Identity\SignsInThroughTheApi;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Scoped roles, delegation per scope and deactivation (S03-B06, B11, B15, S03-S02, S03-S03, S03-S09, S03-R03, S03-R04). */
#[Group('regression')]
#[Group('step-03')]
final class ScopesTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    public function testADepartmentAdminWorksOnlyInsideTheDepartmentSubtree(): void
    {
        [$ownerEmail, $tenant] = $this->account();
        [$leadEmail, $lead] = $this->addMember($tenant, 'employee');
        [$workerEmail, $worker] = $this->addMember($tenant, 'employee');
        [, $seller] = $this->addMember($tenant, 'employee');

        $this->login($ownerEmail, self::PASSWORD);
        $production = $this->create('departments', ['name' => 'Produktion']);
        $assembly = $this->create('departments', ['name' => 'Montage', 'parentId' => $production]);
        $sales = $this->create('departments', ['name' => 'Vertrieb']);
        $this->send('PATCH', '/api/v1/organisation/users/'.$worker, ['departmentId' => $assembly]);
        $this->send('PATCH', '/api/v1/organisation/users/'.$seller, ['departmentId' => $sales]);
        $admin = $this->templateRole('admin');
        $hr = $this->templateRole('hr');
        $employee = $this->templateRole('employee');

        $this->send('PUT', '/api/v1/organisation/users/'.$lead.'/roles', ['assignments' => [['roleId' => $employee], ['roleId' => $admin, 'scopeType' => 'department', 'scopeId' => $production]]]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/organisation/users/'.$lead.'/roles');
        self::assertContains(['roleId' => $admin, 'roleName' => 'Administrator/in', 'template' => 'admin', 'scopeType' => 'department', 'scopeId' => $production], $this->rows('items'));

        $this->login($leadEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/me');
        $permissions = (array) $this->field('permissions');
        self::assertContains('organisation.user.read', $permissions);
        self::assertNotContains('tenant.role.manage', $permissions, 'A scoped role grants only scopable permissions.');
        $this->client->request('GET', '/api/v1/roles');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/v1/organisation/users');
        self::assertSame([$worker], array_column($this->rows('items'), 'id'), 'Only people in Produktion and its sub-departments.');
        $this->client->request('GET', '/api/v1/organisation/users/'.$seller);
        self::assertResponseStatusCodeSame(404);
        $this->send('PATCH', '/api/v1/organisation/users/'.$seller, ['jobTitle' => 'Neu']);
        self::assertResponseStatusCodeSame(404);

        $this->send('PATCH', '/api/v1/organisation/users/'.$worker, ['jobTitle' => 'Monteur']);
        self::assertResponseIsSuccessful();
        $this->send('PATCH', '/api/v1/organisation/users/'.$worker, ['departmentId' => $sales]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/out-of-scope', $this->field('type'));

        $this->send('PUT', '/api/v1/organisation/users/'.$worker.'/roles', ['assignments' => [['roleId' => $employee], ['roleId' => $hr, 'scopeType' => 'department', 'scopeId' => $assembly]]]);
        self::assertResponseStatusCodeSame(204, 'Inside the own subtree the lead may delegate.');
        $this->send('PUT', '/api/v1/organisation/users/'.$worker.'/roles', ['assignments' => [['roleId' => $employee], ['roleId' => $hr, 'scopeType' => 'department', 'scopeId' => $sales]]]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('https://workplace.ydevs.de/problems/permission-delegation-denied', $this->field('type'));
        $this->send('PUT', '/api/v1/organisation/users/'.$worker.'/roles', ['assignments' => [['roleId' => $employee], ['roleId' => $admin]]]);
        self::assertResponseStatusCodeSame(403, 'No company-wide roles from a scoped admin.');

        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'qr', 'firstName' => 'Ben']);
        self::assertResponseStatusCodeSame(403, 'A scoped admin must preset a unit inside the scope.');
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'qr', 'firstName' => 'Ben', 'departmentId' => $assembly]);
        self::assertResponseStatusCodeSame(201);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'qr', 'firstName' => 'Ben', 'departmentId' => $sales]);
        self::assertResponseStatusCodeSame(403);

        $this->login($ownerEmail, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/invitations', ['channel' => 'qr', 'firstName' => 'Lisa', 'departmentId' => $sales]);
        $foreign = $this->text('invitation.id');
        $this->login($leadEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/organisation/invitations');
        self::assertSame(['Ben'], array_column($this->rows('items'), 'firstName'));
        $this->client->request('DELETE', '/api/v1/organisation/invitations/'.$foreign, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(404);

        $this->send('POST', '/api/v1/organisation/users/'.$seller.'/deactivate', []);
        self::assertResponseStatusCodeSame(404);
        $this->send('POST', '/api/v1/organisation/users/'.$lead.'/deactivate', []);
        self::assertResponseStatusCodeSame(404, 'The lead has no department, so the lead is outside the own scope.');

        $this->login($ownerEmail, self::PASSWORD);
        $this->send('PUT', '/api/v1/memberships/'.$lead.'/roles', ['roleIds' => [$employee]]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/organisation/users/'.$lead.'/roles');
        self::assertCount(2, $this->rows('items'), 'The company-wide role endpoint keeps scoped assignments.');
        self::assertNotSame('', $workerEmail);
    }

    public function testDeactivationEndsSessionsAndBlocksSignIn(): void
    {
        [$ownerEmail, $tenant, $slug] = $this->account();
        [$workerEmail, $worker] = $this->addMember($tenant, 'employee');

        $this->login($workerEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseIsSuccessful();
        $workerCookie = $this->sessionCookie();
        self::assertNotNull($workerCookie);

        $this->client->getCookieJar()->clear();
        $this->login($ownerEmail, self::PASSWORD);
        $this->send('POST', '/api/v1/organisation/users/'.$tenant->ownerMembershipId->toString().'/deactivate', []);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/cannot-deactivate-self', $this->field('type'));

        $this->send('POST', '/api/v1/organisation/users/'.$worker.'/deactivate', []);
        self::assertResponseIsSuccessful();
        self::assertSame('suspended', $this->field('status'));
        self::assertEquals([], $this->lastAudit($tenant->tenantId->toString(), 'membership.deactivated'));
        $this->client->request('GET', '/api/v1/organisation/users?status=suspended');
        self::assertSame([$worker], array_column($this->rows('items'), 'id'));

        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($workerCookie);
        $this->client->request('GET', '/api/v1/me');
        self::assertResponseStatusCodeSame(401, 'The open session ends on the next request.');
        $this->login($workerEmail, self::PASSWORD);
        self::assertResponseStatusCodeSame(401);
        self::assertSame('https://workplace.ydevs.de/problems/invalid-credentials', $this->field('type'));

        $this->login($ownerEmail, self::PASSWORD, $slug);
        $this->send('POST', '/api/v1/organisation/users/'.$worker.'/reactivate', []);
        self::assertSame('active', $this->field('status'));
        $this->login($workerEmail, self::PASSWORD);
        self::assertResponseIsSuccessful();
    }

    private function templateRole(string $template): string
    {
        $this->client->request('GET', '/api/v1/roles');
        foreach ($this->rows('items') as $role) {
            if ($template === $role['template'] && \is_string($role['id'])) {
                return $role['id'];
            }
        }
        self::fail('No '.$template.' role.');
    }
}
