<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Organisation\Domain\Profile\OrgProfile;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Integration\Tenancy\CoversTenantIsolation;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** People list, detail and profiles (S03-B05, B06, S03-S01). */
#[Group('regression')]
#[Group('step-03')]
#[CoversTenantIsolation(OrgProfile::class)]
final class UsersTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    public function testAdminsEditProfilesAndEmployeesCannotReadPeople(): void
    {
        [$email, $tenant] = $this->account();
        [$employeeEmail, $employee] = $this->addMember($tenant, 'employee');
        $owner = $tenant->ownerMembershipId->toString();

        $this->login($employeeEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/organisation/users');
        self::assertResponseStatusCodeSame(403);

        $this->login($email, self::PASSWORD);
        $location = $this->create('locations', ['name' => 'Werk 1', 'bundesland' => 'DE-BY']);
        $department = $this->create('departments', ['name' => 'Logistik']);

        $this->send('PATCH', '/api/v1/organisation/users/'.$employee, ['jobTitle' => 'Lagerist', 'departmentId' => $department, 'locationId' => $location, 'managerMembershipId' => $owner, 'personnelNumber' => '4711', 'startDate' => '2026-01-05']);
        self::assertResponseIsSuccessful();
        self::assertSame('Lagerist', $this->field('jobTitle'));
        self::assertSame('4711', $this->field('personnelNumber'));
        self::assertSame('2026-01-05', $this->field('startDate'));
        self::assertSame(['Mitarbeiter/in'], array_column($this->rows('roles'), 'name'));
        self::assertArrayNotHasKey('passwordHash', $this->json());
        self::assertEquals(['changed' => ['jobTitle', 'departmentId', 'locationId', 'managerMembershipId', 'personnelNumber', 'startDate']], $this->lastAudit($tenant->tenantId->toString(), 'profile.changed'));

        $this->send('PATCH', '/api/v1/organisation/users/'.$employee, ['jobTitle' => null]);
        self::assertNull($this->field('jobTitle'));
        self::assertSame('4711', $this->field('personnelNumber'), 'Missing fields keep their value.');

        $this->send('PATCH', '/api/v1/organisation/users/'.$owner, ['personnelNumber' => '4711']);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/personnel-number-taken', $this->field('type'));

        $this->send('PATCH', '/api/v1/organisation/users/'.$owner, ['managerMembershipId' => $employee]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/manager-cycle', $this->field('type'));
        $this->send('PATCH', '/api/v1/organisation/users/'.$owner, ['managerMembershipId' => $owner]);
        self::assertSame('https://workplace.ydevs.de/problems/manager-cycle', $this->field('type'));

        $this->send('PATCH', '/api/v1/organisation/users/'.$owner, ['personnelNumber' => 'mit Leerzeichen', 'startDate' => 'morgen']);
        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['personnelNumber', 'startDate'], array_column($this->rows('violations'), 'field'));

        $this->client->request('DELETE', '/api/v1/organisation/locations/'.$location, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(409, 'A location with people is in use.');
        $this->client->request('DELETE', '/api/v1/organisation/departments/'.$department, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(409, 'A department with people is in use.');
    }

    public function testTheListFiltersSearchesSortsAndPages(): void
    {
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);
        $production = $this->create('departments', ['name' => 'Produktion']);
        $assembly = $this->create('departments', ['name' => 'Montage', 'parentId' => $production]);
        $team = $this->create('teams', ['name' => 'Frühschicht']);

        $people = [];
        foreach (['employee', 'employee', 'admin'] as $template) {
            [, $people[]] = $this->addMember($tenant, $template);
        }
        $this->send('PATCH', '/api/v1/organisation/users/'.$people[0], ['departmentId' => $assembly, 'personnelNumber' => 'P-100']);
        $this->send('PATCH', '/api/v1/organisation/users/'.$people[1], ['departmentId' => $production]);
        $this->send('PUT', '/api/v1/organisation/teams/'.$team.'/members', ['membershipIds' => [$people[2]]]);

        $this->client->request('GET', '/api/v1/organisation/users');
        self::assertSame(4, $this->field('total'));
        self::assertSame(25, $this->field('perPage'));

        $this->client->request('GET', '/api/v1/organisation/users?departmentId='.$production);
        self::assertEqualsCanonicalizing([$people[0], $people[1]], array_column($this->rows('items'), 'id'), 'A department filter includes sub-departments.');

        $this->client->request('GET', '/api/v1/organisation/users?departmentId='.$assembly);
        self::assertSame([$people[0]], array_column($this->rows('items'), 'id'));

        $this->client->request('GET', '/api/v1/organisation/users?teamId='.$team);
        self::assertSame([$people[2]], array_column($this->rows('items'), 'id'));

        $this->client->request('GET', '/api/v1/organisation/users?q=p-100');
        self::assertSame([$people[0]], array_column($this->rows('items'), 'id'), 'Search covers the personnel number.');

        $this->client->request('GET', '/api/v1/organisation/users?sort=-personnelNumber&perPage=1&page=1');
        self::assertSame([$people[0]], array_column($this->rows('items'), 'id'));
        self::assertSame(4, $this->field('total'));

        $this->client->request('GET', '/api/v1/organisation/users?perPage=500&status=gone');
        self::assertResponseStatusCodeSame(422);

        $this->client->request('GET', '/api/v1/organisation/users?departmentId=01937c4e-0000-7000-8000-000000000000');
        self::assertSame('https://workplace.ydevs.de/problems/unknown-unit', $this->field('type'));
    }

    public function testPeopleOfAnotherTenantStayInvisible(): void
    {
        [$emailA, $tenantA] = $this->account();
        [, $memberA] = $this->addMember($tenantA, 'employee');
        $this->login($emailA, self::PASSWORD);
        $this->send('PATCH', '/api/v1/organisation/users/'.$memberA, ['personnelNumber' => '1001']);

        [$emailB, $tenantB] = $this->account();
        [, $memberB] = $this->addMember($tenantB, 'employee');
        $this->login($emailB, self::PASSWORD);

        $this->client->request('GET', '/api/v1/organisation/users');
        self::assertNotContains($memberA, array_column($this->rows('items'), 'id'));
        self::assertSame(2, $this->field('total'));
        $this->client->request('GET', '/api/v1/organisation/users/'.$memberA);
        self::assertResponseStatusCodeSame(404);
        $this->send('PATCH', '/api/v1/organisation/users/'.$memberA, ['jobTitle' => 'Übernommen']);
        self::assertResponseStatusCodeSame(404);
        $this->send('PATCH', '/api/v1/organisation/users/'.$memberB, ['managerMembershipId' => $memberA]);
        self::assertResponseStatusCodeSame(422);

        $this->send('PATCH', '/api/v1/organisation/users/'.$memberB, ['personnelNumber' => '1001']);
        self::assertResponseIsSuccessful('The same personnel number may exist in another tenant.');
    }
}
