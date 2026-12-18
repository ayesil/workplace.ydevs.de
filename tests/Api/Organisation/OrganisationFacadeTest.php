<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Organisation\Application\Api\AudienceSpec;
use App\Organisation\Application\Api\MemberUnits;
use App\Organisation\Application\Api\OrganisationFacade;
use App\Shared\Application\Permission\Scope;
use App\Shared\Application\Tenancy\TenantContext;
use App\Shared\Domain\Id\MembershipId;
use App\Shared\Domain\Tenancy\TenantId;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Audiences, scopes and managers for other modules (S03-B23). */
#[Group('api')]
#[Group('regression')]
#[Group('step-03')]
final class OrganisationFacadeTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    public function testAudiencesAreTheUnionOfUnitsAndActiveMembersOnly(): void
    {
        [$ownerEmail, $tenant] = $this->account();
        [, $worker] = $this->addMember($tenant, 'employee');
        [, $seller] = $this->addMember($tenant, 'employee');
        [, $leaver] = $this->addMember($tenant, 'employee');
        $owner = $tenant->ownerMembershipId->toString();

        $this->login($ownerEmail, self::PASSWORD);
        $plant = $this->create('locations', ['name' => 'Werk 1', 'bundesland' => 'DE-BY']);
        $production = $this->create('departments', ['name' => 'Produktion']);
        $assembly = $this->create('departments', ['name' => 'Montage', 'parentId' => $production]);
        $team = $this->create('teams', ['name' => 'Messe']);
        $this->send('PATCH', '/api/v1/organisation/users/'.$worker, ['departmentId' => $assembly, 'managerMembershipId' => $owner]);
        $this->send('PATCH', '/api/v1/organisation/users/'.$seller, ['locationId' => $plant]);
        $this->send('PATCH', '/api/v1/organisation/users/'.$leaver, ['departmentId' => $assembly]);
        $this->send('PUT', '/api/v1/organisation/teams/'.$team.'/members', ['membershipIds' => [$owner, $worker]]);
        $this->send('POST', '/api/v1/organisation/users/'.$leaver.'/deactivate', []);
        self::assertResponseIsSuccessful();

        $facade = $this->facade($tenant->tenantId);
        $sorted = static function (string ...$ids): array {
            sort($ids);

            return $ids;
        };

        self::assertSame([$worker], $this->audience($facade, new AudienceSpec(departmentIds: [$production])), 'Sub-departments count; deactivated members do not.');
        self::assertSame($sorted($worker, $seller, $owner), $this->audience($facade, new AudienceSpec(locationIds: [$plant], teamIds: [$team])));
        self::assertSame($sorted($worker, $seller, $owner), $this->audience($facade, new AudienceSpec(everyone: true)));
        self::assertSame([], $this->audience($facade, new AudienceSpec(membershipIds: [$leaver])));

        $units = $facade->unitsOf(MembershipId::fromString($worker));
        self::assertInstanceOf(MemberUnits::class, $units);
        self::assertSame([$production, $assembly], $units->departmentPath);
        self::assertSame([$team], $units->teamIds);
        self::assertSame($owner, $facade->managerOf(MembershipId::fromString($worker))?->toString());
        self::assertNull($facade->unitsOf(MembershipId::fromString($leaver)));

        self::assertTrue($facade->isInScope(MembershipId::fromString($worker), new Scope('department', $production)));
        self::assertFalse($facade->isInScope(MembershipId::fromString($worker), new Scope('location', $plant)));
        self::assertTrue($facade->isInScope(MembershipId::fromString($seller), new Scope('location', $plant)));
    }

    /**
     * @return list<string>
     */
    private function audience(OrganisationFacade $facade, AudienceSpec $spec): array
    {
        return array_map(static fn (MembershipId $id): string => $id->toString(), $facade->resolveAudience($spec));
    }

    /** The facade with the tenant entered; the test ends before another tenant is needed. */
    private function facade(TenantId $tenant): OrganisationFacade
    {
        $container = self::getContainer();
        $container->get(TenantContext::class)->reset();
        $container->get(ManagerRegistry::class)->resetManager();
        $container->get(TenantContext::class)->enter($tenant);

        return $container->get(OrganisationFacade::class);
    }
}
