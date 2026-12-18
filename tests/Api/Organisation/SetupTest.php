<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use App\Organisation\Domain\Event\TenantSetupCompleted;
use App\Organisation\Domain\Setup\SetupState;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Integration\Tenancy\CoversTenantIsolation;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Setup wizard (S03-B13, US-ORG-001). */
#[Group('api')]
#[Group('regression')]
#[Group('step-03')]
#[CoversTenantIsolation(SetupState::class)]
final class SetupTest extends WebTestCase
{
    use SignsInThroughTheApi;
    use UsesOrganisationApi;

    private const array ANSWERS = [
        'industry' => 'production',
        'size' => '21-100',
        'locations' => [['name' => 'Werk 1', 'bundesland' => 'DE-BY'], ['name' => 'Werk 2', 'bundesland' => 'DE-SN']],
        'departments' => ['Produktion', 'Logistik'],
        'modules' => ['probe'],
        'admins' => [['email' => 'personal@example.test', 'role' => 'hr']],
    ];

    public function testTheWizardResumesAndAppliesOnce(): void
    {
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/organisation/setup');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->field('step'));
        self::assertNull($this->field('appliedAt'));
        self::assertContains('Produktion', (array) $this->field('departmentTemplates.production'));

        $this->send('PUT', '/api/v1/organisation/setup', ['step' => 2, 'answers' => ['locations' => [['name' => 'Werk 1', 'bundesland' => 'DE-XX']]]]);
        self::assertResponseStatusCodeSame(422);

        $this->send('PUT', '/api/v1/organisation/setup', ['step' => 6, 'answers' => self::ANSWERS]);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/v1/organisation/setup');
        self::assertSame(6, $this->field('step'));
        self::assertSame(self::ANSWERS['departments'], $this->field('answers.departments'));

        $this->send('POST', '/api/v1/organisation/setup/apply', []);
        self::assertResponseIsSuccessful();
        self::assertSame(['locations' => 2, 'departments' => 2, 'modules' => 1, 'invitations' => 1], $this->field('created'));
        self::assertIsString($this->field('state.appliedAt'));
        self::assertEquals(['locations' => 2, 'departments' => 2, 'modules' => 1, 'invitations' => 1], $this->lastAudit($tenant->tenantId->toString(), 'setup.applied'));

        $this->client->request('GET', '/api/v1/organisation/invitations');
        $invitation = $this->rows('items')[0] ?? [];
        self::assertSame('personal@example.test', $invitation['email'] ?? null);
        self::assertCount(1, (array) ($invitation['roleIds'] ?? []));

        $this->client->request('GET', '/api/v1/organisation/departments');
        $logistics = array_column($this->rows('items'), 'id', 'name')['Logistik'] ?? null;
        self::assertIsString($logistics);
        $this->client->request('DELETE', '/api/v1/organisation/departments/'.$logistics, server: ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(204);

        $this->send('POST', '/api/v1/organisation/setup/apply', []);
        self::assertSame(['locations' => 0, 'departments' => 0, 'modules' => 0, 'invitations' => 0], $this->field('created'), 'A deleted suggestion is not created again.');
        self::assertEquals(1, $this->connection()->fetchOne('SELECT COUNT(*) FROM outbox_message WHERE type = ? AND tenant_id = UNHEX(?)', [TenantSetupCompleted::class, str_replace('-', '', $tenant->tenantId->toString())]));
    }

    public function testAnUnknownModuleStopsTheWholeApply(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->send('PUT', '/api/v1/organisation/setup', ['step' => 6, 'answers' => ['locations' => [['name' => 'Werk 1', 'bundesland' => 'DE-BY']], 'modules' => ['nothing']]]);
        $this->send('POST', '/api/v1/organisation/setup/apply', []);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/unknown-module', $this->field('type'));

        $this->client->request('GET', '/api/v1/organisation/locations');
        self::assertSame([], $this->field('items'), 'Nothing is created when one part fails.');
    }
}
