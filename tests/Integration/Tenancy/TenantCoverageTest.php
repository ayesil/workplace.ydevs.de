<?php

declare(strict_types=1);

namespace App\Tests\Integration\Tenancy;

use App\Identity\Domain\Session\UserSession;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/** Runs `app:tests:tenant-coverage` in the gate (S01-T02). */
#[Group('step-01')]
final class TenantCoverageTest extends KernelTestCase
{
    public function testEveryTenantOwnedEntityHasACrossTenantTest(): void
    {
        $tester = new CommandTester(new Application(self::bootKernel())->find('app:tests:tenant-coverage'));

        self::assertSame(0, $tester->execute([]), $tester->getDisplay());
        self::assertStringNotContainsString('MISSING', $tester->getDisplay());
        self::assertStringContainsString(UserSession::class, $tester->getDisplay());
    }
}
