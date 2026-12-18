<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Organisation\Domain\Holiday\CompanyDay;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Integration\Tenancy\CoversTenantIsolation;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Holiday calendars and company days (S03-B14). */
#[Group('api')]
#[Group('regression')]
#[Group('step-03')]
#[CoversTenantIsolation(CompanyDay::class)]
final class HolidaysTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    public function testALocationShowsTheHolidaysOfItsStatePlusCompanyDays(): void
    {
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);
        $augsburg = $this->create('locations', ['name' => 'Werk 1', 'bundesland' => 'DE-BY']);
        $leipzig = $this->create('locations', ['name' => 'Werk 2', 'bundesland' => 'DE-SN']);

        $everywhere = $this->create('company-days', ['date' => '2027-12-24', 'name' => 'Heiligabend']);
        $this->create('company-days', ['date' => '2027-08-08', 'name' => 'Augsburger Friedensfest', 'locationId' => $augsburg]);
        self::assertEquals(['day' => '2027-08-08', 'name' => 'Augsburger Friedensfest', 'locationId' => $augsburg], $this->lastAudit($tenant->tenantId->toString(), 'company_day.added'));

        $this->send('POST', '/api/v1/organisation/company-days', ['date' => '2027-12-24', 'name' => 'Doppelt']);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('https://workplace.ydevs.de/problems/company-day-taken', $this->field('type'));

        $this->client->request('GET', '/api/v1/organisation/holiday-calendars/'.$augsburg.'?year=2027');
        self::assertResponseIsSuccessful();
        $augsburgDays = array_column($this->rows('items'), 'name', 'date');
        self::assertSame('Fronleichnam', $augsburgDays['2027-05-27'] ?? null);
        self::assertSame('Augsburger Friedensfest', $augsburgDays['2027-08-08'] ?? null);
        self::assertSame('Heiligabend', $augsburgDays['2027-12-24'] ?? null);
        self::assertCount(14, $augsburgDays);

        $this->client->request('GET', '/api/v1/organisation/holiday-calendars/'.$leipzig.'?year=2027');
        $leipzigDays = array_column($this->rows('items'), 'name', 'date');
        self::assertSame('Buß- und Bettag', $leipzigDays['2027-11-17'] ?? null);
        self::assertArrayNotHasKey('2027-08-08', $leipzigDays);
        self::assertArrayNotHasKey('2027-05-27', $leipzigDays);

        $this->client->request('GET', '/api/v1/organisation/holiday-calendars/'.$leipzig.'?year=2040');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/holiday-year-out-of-range', $this->field('type'));

        $this->client->request('DELETE', '/api/v1/organisation/locations/'.$augsburg, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(409, 'A location with its own company days is in use.');

        $this->client->request('DELETE', '/api/v1/organisation/company-days/'.$everywhere, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);
        $this->client->request('GET', '/api/v1/organisation/company-days?year=2027');
        self::assertSame(['Augsburger Friedensfest'], array_column($this->rows('items'), 'name'));
    }

    public function testCompanyDaysBelongToOneTenant(): void
    {
        [$emailA] = $this->account();
        $this->login($emailA, self::PASSWORD);
        $location = $this->create('locations', ['name' => 'Werk A', 'bundesland' => 'DE-BY']);
        $day = $this->create('company-days', ['date' => '2027-12-31', 'name' => 'Silvester']);

        [$emailB] = $this->account();
        $this->login($emailB, self::PASSWORD);
        $this->client->request('GET', '/api/v1/organisation/company-days?year=2027');
        self::assertSame([], $this->field('items'));
        $this->client->request('GET', '/api/v1/organisation/holiday-calendars/'.$location.'?year=2027');
        self::assertResponseStatusCodeSame(404);
        $this->send('POST', '/api/v1/organisation/company-days', ['date' => '2027-12-30', 'name' => 'Fremd', 'locationId' => $location]);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('DELETE', '/api/v1/organisation/company-days/'.$day, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(404);
    }
}
