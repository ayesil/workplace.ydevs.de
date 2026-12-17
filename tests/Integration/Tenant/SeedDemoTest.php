<?php

declare(strict_types=1);

namespace App\Tests\Integration\Tenant;

use App\Shared\Application\Tenancy\TenantContext;
use App\Tenant\Application\Api\TenantDirectory;
use App\Tenant\Domain\MembershipRepository;
use App\Tenant\UI\Cli\SeedDemoCommand;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/** S01-O03: the demo seed is idempotent and creates one member per role template. */
#[Group('step-01')]
final class SeedDemoTest extends KernelTestCase
{
    public function testSeedingTwiceGivesTheSameDemoTenant(): void
    {
        $tester = new CommandTester(new Application(self::bootKernel())->find('app:demo:seed'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        self::assertStringNotContainsString(' set ', $tester->getDisplay(), 'The second run changes no password.');

        $tenant = self::getContainer()->get(TenantDirectory::class)->activeTenantId(SeedDemoCommand::SLUG) ?? throw new LogicException('Demo tenant missing.');
        $context = self::getContainer()->get(TenantContext::class);
        $context->reset();

        $memberships = $context->runAsTenant($tenant, static fn (): array => self::getContainer()->get(MembershipRepository::class)->all());
        self::assertGreaterThanOrEqual(4, \count($memberships));
        self::assertCount(1, self::getContainer()->get(TenantDirectory::class)->ownerAccounts($tenant));
    }
}
