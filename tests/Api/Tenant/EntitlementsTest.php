<?php

declare(strict_types=1);

namespace App\Tests\Api\Tenant;

use App\Tenant\Domain\Event\EntitlementChanged;
use App\Tests\Api\Identity\SignsInThroughTheApi;
use App\Tests\Fixtures\Module\ProbeModule;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

#[Group('regression')]
#[Group('step-01')]
final class EntitlementsTest extends WebTestCase
{
    use SignsInThroughTheApi;

    public function testADisabledModuleLooksAbsentAndGrantsNothing(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->request('GET', '/api/v1/probe/items');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/me');
        self::assertSame(['audit', 'identity', 'organisation', 'privacy', 'tenant'], $this->field('modules'));
        self::assertNotContains(ProbeModule::PERMISSION, (array) $this->field('permissions'), 'The owner role holds it, but the module is off.');
    }

    public function testSwitchingAModuleOnOpensItsRoutes(): void
    {
        [$email, $tenant] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->change(['probe' => true]);
        self::assertResponseIsSuccessful();
        self::assertContains(['module' => 'probe', 'kernel' => false, 'enabled' => true, 'dependencies' => []], (array) $this->field('items'));
        self::assertEquals(1, $this->connection()->fetchOne('SELECT COUNT(*) FROM outbox_message WHERE type = ? AND tenant_id = UNHEX(?)', [EntitlementChanged::class, str_replace('-', '', $tenant->tenantId->toString())]));

        $this->client->request('GET', '/api/v1/probe/items');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/api/v1/me');
        self::assertContains(ProbeModule::PERMISSION, (array) $this->field('permissions'));

        $this->change(['probe' => false]);
        $this->client->request('GET', '/api/v1/probe/items');
        self::assertResponseStatusCodeSame(404);
    }

    public function testKernelAndUnknownModulesAreRejected(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->change(['identity' => false]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/kernel-module', $this->field('type'));

        $this->change(['nothing' => true]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/unknown-module', $this->field('type'));
    }

    public function testDependenciesAreSwitchedInOrder(): void
    {
        [$email] = $this->account();
        $this->login($email, self::PASSWORD);

        $this->client->jsonRequest('PUT', '/api/v1/tenant/entitlements', ['modules' => ['probeextra' => true]], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/module-dependency-missing', $this->field('type'));
        self::assertSame('probe', $this->field('missing'));

        $this->client->jsonRequest('PUT', '/api/v1/tenant/entitlements', ['modules' => ['probe' => true, 'probeextra' => true]], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseIsSuccessful();
        self::assertContains(['module' => 'probeextra', 'kernel' => false, 'enabled' => true, 'dependencies' => ['probe']], (array) $this->field('items'));

        $this->client->jsonRequest('PUT', '/api/v1/tenant/entitlements', ['modules' => ['probe' => false]], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('https://workplace.ydevs.de/problems/module-required', $this->field('type'));
        self::assertSame('probeextra', $this->field('requiredBy'));

        $this->client->jsonRequest('PUT', '/api/v1/tenant/entitlements', ['modules' => ['probe' => false, 'probeextra' => false]], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
        self::assertResponseIsSuccessful();
    }

    public function testOnlyTheOwnerTemplateMaySwitchModules(): void
    {
        [, $tenant] = $this->account();
        [$adminEmail] = $this->addMember($tenant, 'admin');
        $this->login($adminEmail, self::PASSWORD);

        $this->client->request('GET', '/api/v1/tenant/entitlements');
        self::assertResponseIsSuccessful();
        $this->change(['probe' => true]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testNobodyCanPrepareAccessToASwitchedOffModule(): void
    {
        [, $tenant] = $this->account();
        [$adminEmail] = $this->addMember($tenant, 'admin');
        $this->login($adminEmail, self::PASSWORD);

        $this->client->jsonRequest('POST', '/api/v1/roles', ['name' => 'Probe vorab', 'permissions' => [ProbeModule::PERMISSION]], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);

        self::assertResponseStatusCodeSame(403);
    }

    public function testModulesAreSwitchedPerTenant(): void
    {
        [$firstEmail] = $this->account();
        $this->login($firstEmail, self::PASSWORD);
        $this->change(['probe' => true]);
        $this->client->getCookieJar()->clear();

        [$secondEmail] = $this->account();
        $this->login($secondEmail, self::PASSWORD);
        $this->client->request('GET', '/api/v1/probe/items');
        self::assertResponseStatusCodeSame(404);
    }

    /**
     * @param array<string, bool> $modules
     */
    private function change(array $modules): void
    {
        $this->client->jsonRequest('PUT', '/api/v1/tenant/entitlements', ['modules' => $modules], ['HTTP_X_CSRF_TOKEN' => $this->csrf()]);
    }
}
