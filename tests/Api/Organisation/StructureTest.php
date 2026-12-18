<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Organisation\Domain\Company\Company;
use App\Organisation\Domain\Department\Department;
use App\Organisation\Domain\Location\Location;
use App\Organisation\Domain\Team\Team;
use App\Organisation\Domain\Team\TeamMember;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Integration\Tenancy\CoversTenantIsolation;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Company, locations, department tree and teams (S03-B01 … B04, S03-S01, S03-S08). */
#[Group('regression')]
#[Group('step-03')]
#[CoversTenantIsolation(Company::class)]
#[CoversTenantIsolation(Location::class)]
#[CoversTenantIsolation(Department::class)]
#[CoversTenantIsolation(Team::class)]
#[CoversTenantIsolation(TeamMember::class)]
final class StructureTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testCompanyDataStartsWithTheTenantNameAndOnlyAdminsChangeIt(): void
    {
        [$email, $tenant] = $this->account();
        [$employee] = $this->addMember($tenant, 'employee');

        $this->login($employee, self::PASSWORD);
        $this->client->request('GET', '/api/v1/organisation/company');
        self::assertResponseIsSuccessful();
        self::assertSame(['legalName', 'address', 'vatId', 'defaultLocale', 'timezone'], array_keys($this->json()));
        self::assertNotSame('', $this->field('legalName'));
        $this->send('PATCH', '/api/v1/organisation/company', ['legalName' => 'Neu GmbH']);
        self::assertResponseStatusCodeSame(403);

        $this->login($email, self::PASSWORD);
        $this->send('PATCH', '/api/v1/organisation/company', ['legalName' => 'Muster Maschinenbau GmbH', 'vatId' => 'DE123456789', 'address' => ['street' => 'Werkstraße 1', 'postalCode' => '86150', 'city' => 'Augsburg']]);
        self::assertResponseIsSuccessful();
        self::assertSame('Augsburg', $this->field('address.city'));
        self::assertSame('DE123456789', $this->field('vatId'));

        $this->send('PATCH', '/api/v1/organisation/company', ['vatId' => null]);
        self::assertNull($this->field('vatId'));
        self::assertSame('Muster Maschinenbau GmbH', $this->field('legalName'));

        $this->send('PATCH', '/api/v1/organisation/company', ['vatId' => 'keine', 'timezone' => 'Mars/Olympus']);
        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['vatId', 'timezone'], array_column($this->rows('violations'), 'field'));

        self::assertSame(['changed'], array_keys($this->lastAudit($tenant->tenantId->toString(), 'company.updated')));
        self::assertEquals(['changed' => ['vatId']], $this->lastAudit($tenant->tenantId->toString(), 'company.updated'));
    }

    public function testLocationsCanBeCreatedRenamedArchivedAndDeleted(): void
    {
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->send('POST', '/api/v1/organisation/locations', ['name' => 'Werk 1', 'bundesland' => 'DE-BY', 'address' => ['city' => 'Augsburg']]);
        self::assertResponseStatusCodeSame(201);
        $id = $this->text('id');
        self::assertSame('Europe/Berlin', $this->field('timezone'));

        $this->send('POST', '/api/v1/organisation/locations', ['name' => 'Werk 1', 'bundesland' => 'DE-NW']);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/unit-name-taken', $this->field('type'));

        $this->send('POST', '/api/v1/organisation/locations', ['name' => 'Werk 2', 'bundesland' => 'DE-XX']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('bundesland', $this->field('violations.0.field'));

        $this->send('PATCH', '/api/v1/organisation/locations/'.$id, ['name' => 'Werk Augsburg', 'status' => 'archived']);
        self::assertResponseIsSuccessful();
        self::assertSame('archived', $this->field('status'));
        self::assertEquals(['changed' => ['name', 'status']], $this->lastAudit($tenant->tenantId->toString(), 'location.changed'));

        $this->client->request('GET', '/api/v1/organisation/locations');
        self::assertSame(['Werk Augsburg'], array_column($this->rows('items'), 'name'));

        $this->client->request('DELETE', '/api/v1/organisation/locations/'.$id, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/organisation/locations/'.$id);
        self::assertResponseStatusCodeSame(404);
    }

    public function testTheDepartmentTreeMovesSubtreesAndRejectsCycles(): void
    {
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);

        $production = $this->create('departments', ['name' => 'Produktion', 'headMembershipId' => $tenant->ownerMembershipId->toString()]);
        $logistics = $this->create('departments', ['name' => 'Logistik', 'parentId' => $production, 'code' => 'LOG']);
        $shipping = $this->create('departments', ['name' => 'Versand', 'parentId' => $logistics]);
        $sales = $this->create('departments', ['name' => 'Vertrieb']);

        $this->send('POST', '/api/v1/organisation/departments', ['name' => 'Logistik', 'parentId' => $production]);
        self::assertResponseStatusCodeSame(409);
        $this->send('POST', '/api/v1/organisation/departments', ['name' => 'Einkauf', 'headMembershipId' => '01937c4e-0000-7000-8000-000000000000']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/unknown-member', $this->field('type'));

        $this->send('POST', '/api/v1/organisation/departments/'.$production.'/move', ['parentId' => $shipping]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/department-cycle', $this->field('type'));

        $this->send('POST', '/api/v1/organisation/departments/'.$logistics.'/move', ['parentId' => $sales]);
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->field('depth'));
        self::assertEquals(['fromParentId' => $production, 'toParentId' => $sales], $this->lastAudit($tenant->tenantId->toString(), 'department.moved'));

        $this->client->request('GET', '/api/v1/organisation/departments');
        $items = array_column($this->rows('items'), null, 'name');
        self::assertSame($sales, $items['Logistik']['parentId']);
        self::assertSame(2, $items['Versand']['depth']);
        self::assertSame($logistics, $items['Versand']['parentId']);
        $order = array_column($this->rows('items'), 'name');
        self::assertLessThan(array_search('Versand', $order, true), array_search('Logistik', $order, true), 'Parents come before children.');

        $this->send('POST', '/api/v1/organisation/departments/'.$logistics.'/move', ['parentId' => null]);
        self::assertSame(0, $this->field('depth'));
        $this->client->request('GET', '/api/v1/organisation/departments/'.$shipping);
        self::assertSame(1, $this->field('depth'));

        $this->client->request('DELETE', '/api/v1/organisation/departments/'.$logistics, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/unit-in-use', $this->field('type'));

        $this->send('PATCH', '/api/v1/organisation/departments/'.$production, ['headMembershipId' => null, 'code' => 'PRD']);
        self::assertNull($this->field('headMembershipId'));
        self::assertSame('PRD', $this->field('code'));
    }

    public function testTeamsSpanDepartmentsAndReplaceTheirMembers(): void
    {
        [$email, $tenant] = $this->account();
        [, $employeeMembership] = $this->addMember($tenant, 'employee');
        $this->login($email, self::PASSWORD);
        $owner = $tenant->ownerMembershipId->toString();

        $department = $this->create('departments', ['name' => 'Instandhaltung']);
        $team = $this->create('teams', ['name' => 'Schichtteam A', 'homeDepartmentId' => $department, 'leadMembershipId' => $owner]);

        $this->send('PUT', '/api/v1/organisation/teams/'.$team.'/members', ['membershipIds' => [$owner, $employeeMembership]]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/organisation/teams/'.$team);
        self::assertEqualsCanonicalizing([$owner, $employeeMembership], $this->field('memberIds'));
        self::assertSame(2, $this->field('memberCount'));

        $this->send('PUT', '/api/v1/organisation/teams/'.$team.'/members', ['membershipIds' => [$employeeMembership]]);
        self::assertEquals(['added' => 0, 'removed' => 1], $this->lastAudit($tenant->tenantId->toString(), 'team.members_changed'));

        $this->client->request('DELETE', '/api/v1/organisation/departments/'.$department, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(409, 'A home department of a team is in use.');

        $this->send('PATCH', '/api/v1/organisation/teams/'.$team, ['homeDepartmentId' => null, 'description' => 'Frühschicht']);
        self::assertNull($this->field('homeDepartmentId'));
        self::assertSame('Frühschicht', $this->field('description'));
        $this->client->request('DELETE', '/api/v1/organisation/departments/'.$department, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);

        $this->client->request('DELETE', '/api/v1/organisation/teams/'.$team, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);
        self::assertEquals(0, $this->connection()->fetchOne('SELECT COUNT(*) FROM organisation_team_member WHERE tenant_id = ?', [$tenant->tenantId->uuid()->toBinary()]));
    }

    public function testEachTenantSeesOnlyItsOwnStructure(): void
    {
        [$emailA, $tenantA] = $this->account();
        $this->login($emailA, self::PASSWORD);
        $this->send('PATCH', '/api/v1/organisation/company', ['legalName' => 'A GmbH']);
        $location = $this->create('locations', ['name' => 'Werk A', 'bundesland' => 'DE-BY']);
        $department = $this->create('departments', ['name' => 'Abteilung A']);
        $team = $this->create('teams', ['name' => 'Team A']);
        $this->send('PUT', '/api/v1/organisation/teams/'.$team.'/members', ['membershipIds' => [$tenantA->ownerMembershipId->toString()]]);

        [$emailB, $tenantB] = $this->account();
        $this->login($emailB, self::PASSWORD);
        $this->client->request('GET', '/api/v1/organisation/company');
        self::assertNotSame('A GmbH', $this->field('legalName'));

        foreach (['locations' => $location, 'departments' => $department, 'teams' => $team] as $kind => $id) {
            $this->client->request('GET', '/api/v1/organisation/'.$kind);
            self::assertSame([], $this->field('items'), $kind.' of tenant A must not be listed.');
            $this->client->request('GET', '/api/v1/organisation/'.$kind.'/'.$id);
            self::assertResponseStatusCodeSame(404);
            $this->send('PATCH', '/api/v1/organisation/'.$kind.'/'.$id, ['name' => 'Übernommen']);
            self::assertResponseStatusCodeSame(404);
        }

        $this->send('PUT', '/api/v1/organisation/teams/'.$team.'/members', ['membershipIds' => []]);
        self::assertResponseStatusCodeSame(404);
        $this->send('POST', '/api/v1/organisation/departments', ['name' => 'Unter A', 'parentId' => $department]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/unknown-unit', $this->field('type'));

        $own = $this->create('teams', ['name' => 'Team B']);
        $this->send('PUT', '/api/v1/organisation/teams/'.$own.'/members', ['membershipIds' => [$tenantA->ownerMembershipId->toString()]]);
        self::assertResponseStatusCodeSame(422, 'A member of tenant A cannot join a team of tenant B.');
        self::assertNotSame($tenantA->tenantId->toString(), $tenantB->tenantId->toString());
    }

    /**
     * @param array<string, mixed> $body
     */
    private function send(string $method, string $path, array $body): void
    {
        $this->client->jsonRequest($method, $path, $body, ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function create(string $kind, array $body): string
    {
        $this->send('POST', '/api/v1/organisation/'.$kind, $body);
        self::assertResponseStatusCodeSame(201, (string) $this->client->getResponse()->getContent());

        return $this->text('id');
    }

    private function text(string $path): string
    {
        $value = $this->field($path);
        self::assertIsString($value);

        return $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(string $path): array
    {
        $rows = $this->field($path);
        self::assertIsArray($rows);
        $result = [];
        foreach ($rows as $row) {
            self::assertIsArray($row);
            $clean = [];
            foreach ($row as $key => $value) {
                $clean[(string) $key] = $value;
            }
            $result[] = $clean;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function lastAudit(string $tenant, string $action): array
    {
        $metadata = $this->connection()->fetchOne('SELECT metadata FROM audit_event WHERE action = ? AND chain = ? ORDER BY sequence DESC LIMIT 1', [$action, $tenant]);
        self::assertIsString($metadata, 'No '.$action.' audit event.');
        $decoded = json_decode($metadata, true);
        self::assertIsArray($decoded);
        $result = [];
        foreach ($decoded as $key => $value) {
            $result[(string) $key] = $value;
        }

        return $result;
    }
}
